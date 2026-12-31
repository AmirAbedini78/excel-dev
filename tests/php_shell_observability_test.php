<?php
/**
 * P17 — assistant chat/job observability without tool arguments or false llm_round.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_observability_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function obs_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function obs_ok(bool $cond, string $msg): void
{
    if (! $cond) {
        obs_fail($msg);
    }
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
$binding = collect($gateway->bindings(1))->firstWhere('usable', true);
obs_ok((bool) $binding, 'admin mapping missing');
$actor = [
    'erpsmart_user_id' => 1,
    'workspace_id' => (int) $binding['workspace_id'],
    'company_id' => (int) $binding['company_id'],
];

$chat = app(Modules\AiBridge\Services\AiBridgeChatService::class);
$chat->useActor($actor);
$reply = $chat->reply('ابزار trial_balance');
$payload = $chat->sanitizeBrowserPayload($reply);

obs_ok(($payload['llm_round'] ?? true) === false, 'chat does not claim llm_round');
obs_ok(isset($payload['mode']) && (string) $payload['mode'] !== '', 'chat exposes mode');
obs_ok(array_key_exists('model', $payload), 'chat exposes model');
obs_ok(isset($payload['tools_used']) && is_array($payload['tools_used']), 'chat exposes tools_used names');
obs_ok(isset($payload['observability']) && is_array($payload['observability']), 'chat exposes observability object');
foreach (['mode', 'model', 'tools_used', 'trace', 'risk', 'proposal_status'] as $key) {
    obs_ok(array_key_exists($key, $payload['observability']), 'observability has '.$key);
}
obs_ok(($payload['observability']['llm_round'] ?? true) === false, 'observability llm_round false');
obs_ok(in_array('trial_balance', $payload['tools_used'], true) || ($payload['tool_result']['tool'] ?? '') === 'trial_balance' || str_contains((string) ($payload['reply'] ?? ''), 'تراز'), 'trial balance tool named without arguments');

$json = json_encode($payload, JSON_UNESCAPED_UNICODE);
obs_ok(! preg_match('/"arguments"\s*:/', (string) $json), 'browser payload has no arguments key');
obs_ok(! preg_match('/"tool_arguments"\s*:/', (string) $json), 'browser payload has no tool_arguments');
obs_ok(! str_contains((string) $json, '"args":'), 'browser payload has no args');

$jobId = (int) ($payload['job_id'] ?? 0);
obs_ok($jobId > 0, 'chat queued a job');
$job = $gateway->jobSnapshot($jobId, $actor);
obs_ok(($job['ok'] ?? false) === true, 'job snapshot ok');
$jobRow = (array) ($job['job'] ?? []);
obs_ok(array_key_exists('mode', $jobRow) && array_key_exists('model', $jobRow), 'job exposes mode/model');
obs_ok(isset($jobRow['tools_used']) && is_array($jobRow['tools_used']), 'job exposes tools_used');
obs_ok(array_key_exists('risk', $jobRow) && array_key_exists('proposal_status', $jobRow), 'job exposes risk and proposal status');
obs_ok(array_key_exists('latency_ms', $jobRow), 'job exposes latency');
$jobJson = json_encode($job, JSON_UNESCAPED_UNICODE);
obs_ok(! preg_match('/"arguments"\s*:/', (string) $jobJson), 'job payload has no arguments');
foreach ((array) ($jobRow['live']['trace'] ?? []) as $event) {
    obs_ok(! isset($event['arguments']) && ! isset($event['args']), 'trace event has no arguments');
}

$ready = $gateway->engineReadiness((int) $actor['workspace_id']);
obs_ok(($ready['llm_round'] ?? true) === false, 'readiness llm_round false');
if (empty($ready['host_api_credentials'])) {
    obs_ok(($payload['llm_round'] ?? true) === false, 'no provider key keeps llm_round false');
    echo "NO LIVE MODEL ROUND: llm_round=false\n";
}

$mcp = (string) config('aibridge.mcp_default', 'off');
obs_ok($mcp === 'off', 'MCP default off');
$conn = $chat->connection();
obs_ok(($conn['mcp_enabled'] ?? true) === false, 'connection reports MCP off');

echo "SHELL OBSERVABILITY TEST: PASS\n";
exit(0);
