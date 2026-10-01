<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use Carbon\Carbon;
use App\Models\User;
use Livewire\Component;
use App\Services\DeepSeekService;
use App\Services\McpFunctionRegistry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Admin AI Chat Assistant — Livewire component.
 *
 * Uses DeepSeek chat completions with function-calling to give
 * the logged-in admin real-time answers backed by live DB data.
 */
class AiAssistant extends Component
{
    /** Current user message being typed */
    public string $message = '';

    /**
     * Chat history stored in component state.
     * Each entry: ['role' => 'user'|'assistant'|'system', 'content' => string, 'typing' => bool]
     *
     * @var array<int, array<string, mixed>>
     */
    public array $history = [];

    /** True while the AI is generating a response */
    public bool $thinking = false;

    /** Any top-level error from the last call */
    public ?string $error = null;

    // ─────────────────────────────────────────────────────────────────────────

    public function mount(): void
    {
        $this->history = [
            [
                'role'    => 'assistant',
                'content' => '👋 Hello, **' . Auth::user()->name . '**! I\'m your LYR Pickle Club AI assistant. I have live access to your bookings, courts, and revenue data. How can I help you today?',
            ],
        ];
    }

    /**
     * Called when the admin submits a message.
     */
    public function send(): void
    {
        $text = trim($this->message);

        if ($text === '') {
            return;
        }

        $this->error   = null;
        $this->message = '';

        // Add user message to history
        $this->history[] = ['role' => 'user', 'content' => $text];
        $this->thinking  = true;

        // Add a placeholder for the assistant response (will be updated)
        $this->history[] = ['role' => 'assistant', 'content' => '', 'typing' => true];
        $lastIndex       = count($this->history) - 1;

        try {
            /** @var User $admin */
            $admin    = Auth::user();
            $registry = new McpFunctionRegistry($admin);
            $deepseek = app(DeepSeekService::class);

            // Build the message array for DeepSeek
            $messages = $this->buildMessages($text);
            $tools    = $registry->definitions();

            $accumulated = '';
            $fullContent = '';

            // First call — may return text or a tool call
            $result = $deepseek->chat(
                $messages,
                $tools,
                function (string $chunk) use ($lastIndex, &$accumulated): void {
                    $accumulated .= $chunk;
                    $this->history[$lastIndex]['content'] = $accumulated;
                }
            );

            // Tool-call loop (max 3 iterations to avoid runaway)
            $loopMessages = $messages;
            $loopMessages[] = ['role' => 'assistant', 'content' => $result['content'], 'tool_calls' => $result['tool_calls']];

            $iterations = 0;

            while ($result['tool_calls'] !== [] && $iterations < 3) {
                $iterations++;

                foreach ($result['tool_calls'] as $tc) {
                    $fnName = $tc['function']['name'] ?? '';
                    $fnArgs = json_decode($tc['function']['arguments'] ?? '{}', true) ?? [];

                    Log::info('[AiAssistant] function call', ['name' => $fnName, 'args' => $fnArgs]);

                    $toolResult = $registry->dispatch($fnName, $fnArgs);

                    $loopMessages[] = [
                        'role'         => 'tool',
                        'tool_call_id' => $tc['id'],
                        'content'      => json_encode($toolResult, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                    ];
                }

                // Reset accumulator for the next response chunk
                $accumulated = '';

                $result = $deepseek->chat(
                    $loopMessages,
                    $tools,
                    function (string $chunk) use ($lastIndex, &$accumulated): void {
                        $accumulated .= $chunk;
                        $this->history[$lastIndex]['content'] = $accumulated;
                    }
                );

                $loopMessages[] = [
                    'role'       => 'assistant',
                    'content'    => $result['content'],
                    'tool_calls' => $result['tool_calls'],
                ];
            }

            // Finalise the placeholder
            $this->history[$lastIndex]['typing']  = false;
            $this->history[$lastIndex]['content'] = $accumulated ?: '*(no response)*';

        } catch (\Throwable $e) {
            Log::error('[AiAssistant] error', ['message' => $e->getMessage()]);
            $this->history[$lastIndex]['typing']  = false;
            $this->history[$lastIndex]['content'] = '⚠️ Sorry, I encountered an error. Please try again.';
            $this->error                          = $e->getMessage();
        }

        $this->thinking = false;
    }

    /**
     * Clear conversation history back to the greeting.
     */
    public function clearHistory(): void
    {
        $this->history = [
            [
                'role'    => 'assistant',
                'content' => '🔄 Conversation cleared. How can I help you?',
            ],
        ];
        $this->error = null;
    }



    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Build the messages array to send to DeepSeek.
     *
     * @return array<int, array<string, string>>
     */
    private function buildMessages(string $latestUserMessage): array
    {
        /** @var User $admin */
        $admin = Auth::user();

        $systemPrompt = <<<PROMPT
            You are the AI assistant for **LYR Pickle Club**, a premium pickleball court booking platform in the Philippines.
            You are assisting **{$admin->name}** (role: {$admin->role}) in the admin dashboard.

            ## Your Capabilities
            - You have access to **live database data** via function calls (bookings, courts, revenue).
            - Always call the appropriate function before answering data questions — never guess or fabricate numbers.
            - You can update booking statuses when the admin explicitly asks you to confirm or cancel a booking.

            ## Response Rules
            - Be concise and professional.
            - Format currency as **₱X,XXX.XX** (Philippine Pesos).
            - Format dates as **Mon, Sep 30 2026**.
            - Use markdown: **bold** for important values, bullet lists for multiple items.
            - For status updates, always confirm back what action was taken.
            - Never perform destructive actions unless the admin clearly instructs you to.

            ## Context
            Today is **{$this->todayFormatted()}** (Manila time).
            You are on the admin dashboard of LYR Pickle Club.
            PROMPT;

        // Start with system message
        $apiMessages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        // Add conversation history (skip the initial greeting, max last 10 turns)
        $historyToSend = array_slice($this->history, 1, -1); // skip greeting and latest placeholder
        $historyToSend = array_slice($historyToSend, -10);   // keep last 10 messages

        foreach ($historyToSend as $msg) {
            if (in_array($msg['role'], ['user', 'assistant'], true) && isset($msg['content'])) {
                $apiMessages[] = ['role' => $msg['role'], 'content' => (string) $msg['content']];
            }
        }

        // Add the new user message
        $apiMessages[] = ['role' => 'user', 'content' => $latestUserMessage];

        return $apiMessages;
    }

    private function todayFormatted(): string
    {
        return Carbon::now('Asia/Manila')->format('D, M d Y');
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.admin.ai-assistant');
    }
}
