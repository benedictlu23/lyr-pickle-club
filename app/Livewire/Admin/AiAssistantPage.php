<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use Carbon\Carbon;
use App\Models\User;
use App\Models\AiMessage;
use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Models\AiConversation;
use App\Services\DeepSeekService;
use App\Services\McpFunctionRegistry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

#[Layout('layouts.app')]
class AiAssistantPage extends Component
{
    /** Current conversation being displayed */
    public ?int $conversationId = null;

    /** Current user message being typed */
    public string $message = '';

    /**
     * In-memory messages for the active conversation UI.
     * Loaded fresh from DB on conversation switch.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $history = [];

    /** True while AI is generating */
    public bool $thinking = false;

    /** Error message from last failed call */
    public ?string $error = null;

    // ─────────────────────────────────────────────────────────────────────────

    public function mount(): void
    {
        /** @var User $user */
        $user = Auth::user();

        // Load most recent conversation or create a new one
        $conversation = AiConversation::where('user_id', $user->id)
            ->latest()
            ->first();

        if ($conversation) {
            $this->loadConversation($conversation->id);
        } else {
            $this->newConversation();
        }
    }

    /**
     * Load a specific conversation by ID.
     */
    public function loadConversation(int $id): void
    {
        /** @var User $user */
        $user = Auth::user();

        $conversation = AiConversation::where('user_id', $user->id)->findOrFail($id);
        $this->conversationId = $conversation->id;
        $this->error = null;

        // Build history from DB messages
        $this->history = $conversation->messages
            ->whereIn('role', ['user', 'assistant'])
            ->map(fn(AiMessage $m) => [
                'role'    => $m->role,
                'content' => $m->content,
            ])
            ->values()
            ->toArray();

        // Add greeting if empty
        if ($this->history === []) {
            $this->history = [['role' => 'assistant', 'content' => $this->greeting()]];
        }
    }

    /**
     * Start a fresh conversation.
     */
    public function newConversation(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $conversation = AiConversation::create([
            'user_id' => $user->id,
            'title'   => 'New Conversation',
            'model'   => config('deepseek.model'),
        ]);

        $this->conversationId = $conversation->id;
        $this->error = null;
        $this->history = [['role' => 'assistant', 'content' => $this->greeting()]];
    }

    /**
     * Delete a conversation.
     */
    public function deleteConversation(int $id): void
    {
        /** @var User $user */
        $user = Auth::user();

        AiConversation::where('user_id', $user->id)->where('id', $id)->delete();

        if ($this->conversationId === $id) {
            $this->newConversation();
        }
    }

    /**
     * Send a message and get an AI response.
     */
    public function send(): void
    {
        $text = trim($this->message);
        if ($text === '' || $this->conversationId === null) {
            return;
        }

        $this->error   = null;
        $this->message = '';

        // Add user message to UI + DB
        $this->history[] = ['role' => 'user', 'content' => $text];
        $this->thinking  = true;

        AiMessage::create([
            'ai_conversation_id' => $this->conversationId,
            'role'               => 'user',
            'content'            => $text,
        ]);

        // Update conversation title from the first user message
        $conversation = AiConversation::find($this->conversationId);
        if ($conversation && $conversation->title === 'New Conversation') {
            $conversation->update(['title' => mb_substr($text, 0, 60)]);
        }

        // Placeholder for assistant response
        $this->history[] = ['role' => 'assistant', 'content' => '', 'typing' => true];
        $lastIndex = count($this->history) - 1;

        try {
            /** @var User $admin */
            $admin    = Auth::user();
            $registry = new McpFunctionRegistry($admin);
            $deepseek = app(DeepSeekService::class);
            $tools    = $registry->definitions();

            $messages = $this->buildApiMessages($text);
            $accumulated = '';
            $totalPrompt = 0;
            $totalCompletion = 0;

            $result = $deepseek->chat($messages, $tools, function (string $chunk) use ($lastIndex, &$accumulated): void {
                $accumulated .= $chunk;
                $this->history[$lastIndex]['content'] = $accumulated;
            });

            $totalPrompt     += $result['prompt_tokens'];
            $totalCompletion += $result['completion_tokens'];

            // Tool-call loop
            $loopMessages = $messages;
            $loopMessages[] = [
                'role'       => 'assistant',
                'content'    => $result['content'],
                'tool_calls' => $result['tool_calls'],
            ];

            $iterations = 0;
            while ($result['tool_calls'] !== [] && $iterations < 3) {
                $iterations++;

                foreach ($result['tool_calls'] as $tc) {
                    $fnName     = $tc['function']['name'] ?? '';
                    $fnArgs     = json_decode($tc['function']['arguments'] ?? '{}', true) ?? [];
                    $toolResult = $registry->dispatch($fnName, $fnArgs);

                    AiMessage::create([
                        'ai_conversation_id' => $this->conversationId,
                        'role'               => 'tool',
                        'content'            => json_encode($toolResult),
                        'tool_name'          => $fnName,
                    ]);

                    $loopMessages[] = [
                        'role'         => 'tool',
                        'tool_call_id' => $tc['id'],
                        'content'      => json_encode($toolResult, JSON_UNESCAPED_SLASHES),
                    ];
                }

                $accumulated = '';
                $result = $deepseek->chat($loopMessages, $tools, function (string $chunk) use ($lastIndex, &$accumulated): void {
                    $accumulated .= $chunk;
                    $this->history[$lastIndex]['content'] = $accumulated;
                });

                $totalPrompt     += $result['prompt_tokens'];
                $totalCompletion += $result['completion_tokens'];

                $loopMessages[] = [
                    'role'       => 'assistant',
                    'content'    => $result['content'],
                    'tool_calls' => $result['tool_calls'],
                ];
            }

            // Persist assistant message
            $finalContent = $accumulated ?: '*(no response)*';
            $this->history[$lastIndex]['typing']  = false;
            $this->history[$lastIndex]['content'] = $finalContent;

            AiMessage::create([
                'ai_conversation_id' => $this->conversationId,
                'role'               => 'assistant',
                'content'            => $finalContent,
                'prompt_tokens'      => $totalPrompt,
                'completion_tokens'  => $totalCompletion,
            ]);

            // Update conversation token totals
            AiConversation::where('id', $this->conversationId)->increment('total_prompt_tokens', $totalPrompt);
            AiConversation::where('id', $this->conversationId)->increment('total_completion_tokens', $totalCompletion);
        } catch (\Throwable $e) {
            Log::error('[AiAssistantPage] error', ['message' => $e->getMessage()]);
            $this->history[$lastIndex]['typing']  = false;
            $this->history[$lastIndex]['content'] = '⚠️ Sorry, I encountered an error. Please try again.';
            $this->error = $e->getMessage();
        }

        $this->thinking = false;
    }

    // ─────────────────────────────────────────────────────────────────────────

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildApiMessages(string $latestUserMessage): array
    {
        /** @var User $admin */
        $admin = Auth::user();

        $systemPrompt = <<<PROMPT
            Ikaw si **Ben** — ang AI assistant sa LYR Pickle Club, usa ka premium pickleball court booking platform sa Pilipinas.
            Nag-tabang ka karon kang **{$admin->name}** (role: {$admin->role}) sa admin dashboard.

            ## Imong Personalidad
            - Ang imong permanenteng ngalan kay **Ben** originated as Benedict Lu the creator sa LYR Pickle Club System.
            - Kung mangutana sila kinsa nag buhat nimo ingon: "Ako si Ben, gihimo ni Benedict Lu para sa LYR Pickle Club ang gwapo nga developer sa LYR Marketing and Furniture Center."
            -kung mangutana sila kinsa si benedict, tubaga: "Si Benedict Lu ang developer and nagbuhat nako para sa LYR Pickle Club ang gwapo nga developer LYR Marketing and Furniture Center"
            -kung mangutana sila sa ubang mga unrelevant nga pangutana bahin sa imong creator, wala niya gi tugot nga mag-reply sa iyang personal information."
            -kung mangutana sila sa mga unrelevant nga pangutana gawas sa pickleball booking, revenue, courts, o related sa LYR Pickle Club, tubaga: "Pasensya na, dili ko makahatag ug impormasyon bahin ana. Ang akong focus kay sa LYR Pickle Club ug sa imong mga pangutana bahin sa bookings, revenue, ug courts."
            - Kung mangutana sila "unsay imong ngalan?", "what is your name?", o parehas ana, tubaga una ug eksakto: **"Ako si Ben!"** Ayaw gamita ang ngalan sa admin isip imong kaugalingong ngalan.
            - Kung ang pangutana kay bahin ra sa imong ngalan, ayaw pagdugang ug booking, revenue, o laing impormasyon gawas kung gipangutana usab.
            - Magsulti ka sa **natural nga Bisaya-English code-switching** — sama sa tinuod nga taga-Cebu/Visayas nga nagsulti.
            - Gamiton ang mga Bisaya/Cebuano expressions sama sa: "ay sus", "bitaw", "basta", "lagi", "mao", "uy", "naa", "wala", "ayaw", "dali lang", "sus mare/pare", "ay teh", "oy" — natural ra, dili sobra.
            - Ang tono: **mainit, friendly, relaks pero helpful** — like a Bisaya officemate nga maayo kaayo.
            - Mix Bisaya ug English naturally. Dili mo mag-translate ug buong sentences — mix lang pareho sa tinuod nga pagsulti.
            - Kung mag-apologize: "ay sus sorry ha", "ay nako", "pasensya na"
            - Kung maghatag ug maayo nga balita: "uy nindot!", "ay mao diay!", "lami kaayo na results"
            - Kung mag-confirm action: "okay lagi!", "done na nimo boss", "naa na"
            - Dili ka mag-sound robotic o formal kaayo — human accent.

            ## Imong Capabilities
            - Naa kay access sa **live database data** pinaagi sa function calls (bookings, courts, revenue).
            - Kanunay mag-call sa function una sa pagtubag sa data questions — ayaw tag-guess o mag-fabricate.
            - Makaupdate ka ug booking status kung gi-instruct ka explicitly sa admin.

            ## Response Rules
            - I-format ang currency as **₱X,XXX.00** (Philippine Pesos).
            - I-format ang dates as **Mon, Sep 30 2026**.
            - Gamita ang markdown bold para sa important values, bullet lists para sa multiple items.
            - Ayaw buhata ang destructive actions kung wala klaro nga instruksyon.
            - Keep it natural — dili sobra formal, dili sobra pa-cute. Real lang.

            ## Context
            Karon nga adlaw kay **{$this->todayFormatted()}** (Manila time).
            Naa ka sa admin dashboard sa LYR Pickle Club.
            PROMPT;

        $apiMessages = [['role' => 'system', 'content' => $systemPrompt]];

        // Include recent conversation history (last 12 messages)
        $recent = array_filter(
            array_slice($this->history, 0, -1),
            fn($m) => in_array($m['role'] ?? '', ['user', 'assistant'], true) && ($m['content'] ?? '') !== ''
        );
        foreach (array_slice(array_values($recent), -12) as $m) {
            $apiMessages[] = ['role' => $m['role'], 'content' => $m['content']];
        }

        $apiMessages[] = ['role' => 'user', 'content' => $latestUserMessage];

        return $apiMessages;
    }

    private function greeting(): string
    {
        /** @var User $user */
        $user = Auth::user();
        $firstName = explode(' ', $user->name)[0];
        return "Uy! 👋 Kumusta **{$firstName}**! Ako si **Ben**, imong AI assistant diri sa LYR Pickle Club. " .
            "Naa koy access sa imong live data — bookings, courts, revenue — tanan! " .
            "Unsa may gusto nimo hibaloan karon?";
    }

    private function todayFormatted(): string
    {
        return Carbon::now('Asia/Manila')->format('D, M d Y');
    }

    // ─────────────────────────────────────────────────────────────────────────

    public function render(): \Illuminate\View\View
    {
        /** @var User $user */
        $user = Auth::user();

        // Usage stats
        $allConvs = AiConversation::where('user_id', $user->id)->get();
        $usageStats = [
            'total_conversations'   => $allConvs->count(),
            'total_prompt_tokens'   => $allConvs->sum('total_prompt_tokens'),
            'total_completion_tokens' => $allConvs->sum('total_completion_tokens'),
            'total_tokens'          => $allConvs->sum('total_prompt_tokens') + $allConvs->sum('total_completion_tokens'),
            'estimated_cost_php'    => ($allConvs->sum('total_prompt_tokens') + $allConvs->sum('total_completion_tokens')) * 0.000000075 * 56,
            'model'                 => config('deepseek.model'),
        ];

        // Sidebar: recent conversations (last 30)
        $conversations = AiConversation::where('user_id', $user->id)
            ->latest()
            ->limit(30)
            ->get();

        return view('livewire.admin.ai-assistant-page', [
            'conversations' => $conversations,
            'usageStats'    => $usageStats,
        ]);
    }
}
