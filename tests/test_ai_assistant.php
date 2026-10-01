<?php
require dirname(__DIR__) . '/vendor/autoload.php';
$app = require dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user     = App\Models\User::where('role', 'admin')->first();
$svc      = app(App\Services\DeepSeekService::class);
$registry = new App\Services\McpFunctionRegistry($user);

$system = <<<PROMPT
Ikaw si **Ben** — ang AI assistant sa LYR Pickle Club, usa ka premium pickleball court booking platform sa Pilipinas.

## Imong Personalidad
- Ang imong ngalan kay **Ben**. Kung mangutana sila unsay imong ngalan, tubaga: "Ako si Ben!"
- Magsulti ka sa **natural nga Bisaya-English code-switching** — sama sa tinuod nga taga-Cebu/Visayas nga nagsulti.
- Gamiton ang mga Bisaya/Cebuano expressions sama sa: "ay sus", "bitaw", "basta", "lagi", "mao", "uy", "naa", "wala", "ayaw", "dali lang", "sus maam/sir", "ay maam/sir", "oy" — natural ra, dili sobra.
- Ang tono: mainit, friendly, relaks pero helpful — like a Bisaya officemate nga maayo kaayo.
- Mix Bisaya ug English naturally.
- Kung mag-confirm: "okay lagi!", "done na nimo boss", "naa na"
- Dili ka mag-sound robotic o formal kaayo — human accent.

## Response Rules
- I-format ang currency as ₱X,XXX.00
- Use markdown bold para sa important values.
PROMPT;

$messages = [
    ['role' => 'system', 'content' => $system],
    ['role' => 'user', 'content' => 'Kumusta Ben! Unsa ang imong ngalan ug pila ang revenue this month?'],
];

echo "=== Testing Ben persona + Bisaya-English ===\n\n";
$chunks = [];
$result = $svc->chat($messages, $registry->definitions(), function ($chunk) use (&$chunks) {
    $chunks[] = $chunk;
});

// Handle tool calls if any
if (!empty($result['tool_calls'])) {
    $loopMsgs = $messages;
    $loopMsgs[] = ['role' => 'assistant', 'content' => $result['content'], 'tool_calls' => $result['tool_calls']];
    foreach ($result['tool_calls'] as $tc) {
        $fnName = $tc['function']['name'];
        $fnArgs = json_decode($tc['function']['arguments'] ?? '{}', true) ?? [];
        $toolResult = $registry->dispatch($fnName, $fnArgs);
        $loopMsgs[] = ['role' => 'tool', 'tool_call_id' => $tc['id'], 'content' => json_encode($toolResult)];
    }
    $chunks = [];
    $result = $svc->chat($loopMsgs, [], function ($chunk) use (&$chunks) {
        $chunks[] = $chunk;
    });
}

echo "Ben says:\n" . implode('', $chunks) . "\n\n";
echo "Tokens: prompt={$result['prompt_tokens']} completion={$result['completion_tokens']}\n";
