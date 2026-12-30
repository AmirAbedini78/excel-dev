<?php
/**
 * Native Assistant read plane: history, job progress, settings names, suggestions, feedback, RAG.
 * Does not call a live LLM and does not post GL, stock, or cash.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function ap_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

$reader = file_get_contents($root.'/erpsmart/modules/AiBridge/app/Support/AssistantPlaneReader.php');
foreach (['GEMINI_API_KEY', 'XAI_API_KEY', 'token_hash', 'INSERT ', 'UPDATE ', 'DELETE '] as $forbidden) {
    if (str_contains($reader, $forbidden)) {
        ap_fail('assistant plane reader contains '.$forbidden);
    }
}
if (! str_contains($reader, "'mutation' => false") || ! str_contains($reader, "'secrets' => 'hidden'")) {
    ap_fail('assistant plane reader must stay read-only and hide secrets');
}

$home = file_get_contents($root.'/erpsmart/modules/Assistant/resources/js/views/AssistantHome.vue');
foreach (['کاتالوگ ابزار', 'تاریخچه گفتگو', 'پیشرفت کارها', 'پیشنهادهای هوشمند', 'بازخورد', 'منابع بازیابی'] as $label) {
    if (! str_contains($home, $label)) {
        ap_fail('Assistant home missing '.$label);
    }
}
if (str_contains($home, 'dir="rtl"')) {
    ap_fail('Assistant input should use dir=auto');
}

$jobModel = file_get_contents($root.'/erpsmart/modules/Assistant/app/Models/AiJob.php');
foreach (['prompt', 'result_text', 'result_json', 'error_text'] as $hidden) {
    if (! str_contains($jobModel, $hidden)) {
        ap_fail('AiJob must keep hiding '.$hidden.' on resource CRUD');
    }
}

$chat = file_get_contents($root.'/erpsmart/modules/AiBridge/app/Services/AiBridgeChatService.php');
if (! str_contains($chat, 'proposal_required') || ! str_contains($chat, 'llm_round')) {
    ap_fail('chat must refuse business mutations and report llm_round honestly');
}
if (! str_contains($chat, 'ai_jobs') || ! str_contains($chat, 'queueChat')) {
    ap_fail('chat must enqueue the root ai_jobs queue');
}

$mcp = (string) config('aibridge.mcp_default', 'off');
if ($mcp !== 'off') {
    ap_fail('MCP default must stay off');
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
$binding = collect($gateway->bindings(1))->firstWhere('usable', true);
if (! $binding) {
    ap_fail('admin mapping missing');
}
$actor = [
    'erpsmart_user_id' => 1,
    'workspace_id' => (int) $binding['workspace_id'],
    'company_id' => (int) $binding['company_id'],
];
$plane = $gateway->scoped($actor, static fn (): array => Modules\AiBridge\Support\AssistantPlaneReader::overview());
if (($plane['ok'] ?? false) !== true || ($plane['mutation'] ?? true) !== false) {
    ap_fail('plane overview must be a successful read');
}
foreach (['conversations', 'jobs', 'suggestions', 'feedback', 'rag_sources', 'engine'] as $key) {
    if (! array_key_exists($key, $plane)) {
        ap_fail('plane missing '.$key);
    }
}
$engineJson = json_encode($plane['engine'] ?? [], JSON_UNESCAPED_UNICODE);
if (preg_match('/AIza|sk-|GEMINI_API_KEY|XAI_API_KEY/', (string) $engineJson)) {
    ap_fail('engine display leaked a secret');
}

echo "ASSISTANT PLANE TEST: PASS\n";
