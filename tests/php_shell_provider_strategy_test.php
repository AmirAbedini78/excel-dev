<?php
/**
 * R10 / ED-AI-014 — provider strategy persisted where the engine reads it.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_provider_strategy_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Users\Models\User;

function strategy_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function strategy_ok(bool $cond, string $msg): void
{
    if (! $cond) {
        strategy_fail($msg);
    }
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
strategy_ok($gateway->available(), 'root kernel mounted');
$gateway->kernel();

strategy_ok((string) pdo()->query('SELECT DATABASE()')->fetchColumn() === 'exceldev_sor', 'provider strategy test requires exceldev_sor');

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
strategy_ok($admin !== null, 'super admin missing');

$api = function (User $user, string $method, string $uri, array $data = []) use ($app, $kernel): array {
    $app['auth']->forgetGuards();
    $app['auth']->guard('web')->setUser($user);
    $app['auth']->guard('sanctum')->setUser($user);
    $request = Request::create('/api'.$uri, $method, [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ], $data ? json_encode($data) : null);
    $response = $kernel->handle($request);

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: [], (string) $response->getContent()];
};

$originalStrategy = pdo()->query("SELECT `key`,`value`,`encrypted` FROM settings WHERE `key`='ai_provider_strategy'")->fetch();
$originalMode = pdo()->query("SELECT `key`,`value`,`encrypted` FROM settings WHERE `key`='ai_engine_mode'")->fetch();
$proposalBefore = pdo()->query('SELECT id, status, row_version FROM ai_action_proposals WHERE id=1 LIMIT 1')->fetch() ?: [];

$createdUsers = [];
$tag = 'R10STRAT'.strtoupper(bin2hex(random_bytes(3)));

$restoreSetting = static function (string $key, $original): void {
    if (is_array($original) && array_key_exists('value', $original)) {
        setting_set($key, (string) $original['value'], (int) ($original['encrypted'] ?? 0));

        return;
    }
    pdo()->prepare('DELETE FROM settings WHERE `key`=?')->execute([$key]);
    $cache = &setting_runtime_cache();
    unset($cache[$key]);
};

$cleanup = static function () use ($originalStrategy, $originalMode, $restoreSetting, &$createdUsers): void {
    $restoreSetting('ai_provider_strategy', $originalStrategy);
    $restoreSetting('ai_engine_mode', $originalMode);
    foreach ($createdUsers as $uid) {
        User::query()->whereKey($uid)->delete();
    }
};
register_shutdown_function(static function () use ($cleanup): void {
    $cleanup();
});

$payloadHasSecret = static function (string $raw): bool {
    $lower = strtolower($raw);
    foreach (['gemini_api_key', 'xai_api_key', 'grok_api_key', 'api_key', 'sk-', 'bearer '] as $needle) {
        if (str_contains($lower, $needle)) {
            return true;
        }
    }
    $gemini = trim((string) getenv('GEMINI_API_KEY'));
    $xai = trim((string) getenv('XAI_API_KEY'));
    if ($gemini !== '' && str_contains($raw, $gemini)) {
        return true;
    }
    if ($xai !== '' && str_contains($raw, $xai)) {
        return true;
    }

    return false;
};

try {
    $restoreSetting('ai_provider_strategy', false);
    strategy_ok(AiHostApiEngine::configuredProviderStrategy() === 'local_first', 'unset strategy must default to local_first, got '.AiHostApiEngine::configuredProviderStrategy());
    [$defStatus, $defBody, $defRaw] = $api($admin, 'GET', '/aibridge/connection');
    strategy_ok($defStatus === 200, "GET connection default returned $defStatus");
    strategy_ok(($defBody['connection']['provider_strategy'] ?? '') === 'local_first', 'GET default strategy is not local_first');
    strategy_ok(! $payloadHasSecret($defRaw), 'default connection payload leaked a secret');

    $nonAdmin = User::query()->create([
        'name' => $tag.' clerk',
        'email' => strtolower($tag).'.clerk@example.test',
        'password' => bcrypt('StrategyTest!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => false,
        'access_api' => true,
    ]);
    $createdUsers[] = (int) $nonAdmin->id;

    [$denyStatus] = $api($nonAdmin, 'PUT', '/aibridge/connection', ['provider_strategy' => 'cloud_only']);
    strategy_ok($denyStatus === 403, "non-admin strategy save returned $denyStatus");

    [$invalidStatus, $invalidBody] = $api($admin, 'PUT', '/aibridge/connection', ['provider_strategy' => 'ollama_only']);
    strategy_ok($invalidStatus === 422, "invalid strategy returned $invalidStatus: ".json_encode($invalidBody, JSON_UNESCAPED_UNICODE));
    strategy_ok(AiHostApiEngine::configuredProviderStrategy() === 'local_first', 'invalid strategy mutated the stored value');

    $chat = app(Modules\AiBridge\Services\AiBridgeChatService::class);

    foreach (['local_only', 'local_first', 'cloud_first', 'cloud_only'] as $strategy) {
        [$status, $body, $raw] = $api($admin, 'PUT', '/aibridge/connection', ['provider_strategy' => $strategy]);
        strategy_ok($status === 200 && ! empty($body['ok']), "admin save $strategy failed: ".json_encode($body, JSON_UNESCAPED_UNICODE));
        strategy_ok(! $payloadHasSecret($raw), "save $strategy payload leaked a secret");

        $fromDb = (string) pdo()->query("SELECT `value` FROM settings WHERE `key`='ai_provider_strategy'")->fetchColumn();
        strategy_ok($fromDb === $strategy, "root settings table stored $fromDb, expected $strategy");
        strategy_ok(AiHostApiEngine::configuredProviderStrategy() === $strategy, 'AiHostApiEngine configuredProviderStrategy is '.AiHostApiEngine::configuredProviderStrategy()." after $strategy");
        strategy_ok(setting('ai_provider_strategy', '') === $strategy, "setting() read diverged after $strategy");

        $connection = $body['connection'] ?? [];
        strategy_ok(($connection['provider_strategy'] ?? '') === $strategy, "connection provider_strategy after save $strategy is ".($connection['provider_strategy'] ?? ''));
        strategy_ok(($connection['stored_provider_strategy'] ?? '') === $strategy, "stored_provider_strategy after save $strategy diverged");
        strategy_ok(in_array($strategy, $connection['provider_strategies'] ?? [], true), 'provider_strategies list missing saved value');
        strategy_ok(($connection['local_available'] ?? true) === false, 'PHP host claimed local Ollama is available');

        [$getStatus, $getBody, $getRaw] = $api($admin, 'GET', '/aibridge/connection');
        strategy_ok($getStatus === 200, "GET connection returned $getStatus");
        strategy_ok(! $payloadHasSecret($getRaw), "GET $strategy payload leaked a secret");
        $shown = $getBody['connection'] ?? [];
        strategy_ok(($shown['provider_strategy'] ?? '') === $strategy, 'GET connection displayed a different strategy than saved');
        strategy_ok(($shown['stored_provider_strategy'] ?? '') === $strategy, 'GET stored_provider_strategy diverged');

        $ready = $gateway->engineReadiness();
        strategy_ok(($ready['provider_strategy'] ?? '') === $strategy, 'engineReadiness strategy diverged from saved value');
        strategy_ok(($ready['llm_round'] ?? true) === false, 'readiness claimed a live model round');
        strategy_ok(($ready['local_available'] ?? true) === false, 'readiness claimed local inference on PHP host');
    }

    [$localStatus, $localBody] = $api($admin, 'PUT', '/aibridge/connection', ['provider_strategy' => 'local_only', 'engine_mode' => 'host_api']);
    strategy_ok($localStatus === 200 && ! empty($localBody['ok']), 'saving local_only with host_api failed');
    strategy_ok(AiHostApiEngine::cloudClosedByPolicy() === true, 'local_only did not close cloud policy');
    strategy_ok(AiHostApiEngine::resolveMode(null) === 'remote_worker', 'local_only left Host API resolved as cloud path');
    strategy_ok(AiHostApiEngine::isHostApiActive(null) === false, 'local_only left Host API active');
    strategy_ok(AiHostApiEngine::hasHostApiCredentials() === false, 'local_only still treated cloud Host API credentials as usable');
    $blocked = AiHostApiEngine::chat('gemini', 'gemini-3.5-flash-lite', 'sys', 'user');
    strategy_ok(($blocked['status'] ?? '') === 'blocked', 'local_only did not block Host API gemini chat: '.json_encode($blocked));
    strategy_ok(($blocked['transport_error'] ?? '') === 'provider_blocked_by_local_only_policy', 'local_only chat error was not the policy block');
    $blockedGrok = AiHostApiEngine::chat('grok', 'grok-4.7', 'sys', 'user');
    strategy_ok(($blockedGrok['status'] ?? '') === 'blocked', 'local_only did not block Host API grok chat');
    $facade = AiBridgeFacade::hostChatReply('سلام');
    strategy_ok(($facade['ok'] ?? true) === false, 'local_only hostChatReply succeeded');
    strategy_ok(($facade['error'] ?? '') === 'provider_blocked_by_local_only_policy', 'local_only hostChatReply error was '.($facade['error'] ?? ''));
    strategy_ok(AiHostApiEngine::drainQueuedJobs(1, 1) === 0, 'local_only still drained Host API jobs');
    strategy_ok(AiRepository::processHostApiQueuedJobs(1, 1) === 0, 'local_only still processed Host API jobs');
    $localConn = $localBody['connection'] ?? [];
    strategy_ok(! empty($localConn['cloud_closed']), 'connection did not report cloud_closed under local_only');
    strategy_ok(str_contains((string) ($localConn['cloud_status'] ?? ''), 'بسته'), 'local_only cloud_status was not honest Persian');
    strategy_ok(str_contains((string) ($localConn['local_status'] ?? ''), 'اجرا نمی‌شود'), 'local_only local_status did not say Ollama is unavailable');

    $keysPresent = AiHostApiEngine::runtimeCloudKeyPresent();
    $readyNow = $gateway->engineReadiness();
    strategy_ok(($readyNow['llm_round'] ?? true) === false, 'llm_round became true');
    if (! $keysPresent && empty($readyNow['worker_healthy'])) {
        $honest = (string) (($api($admin, 'GET', '/aibridge/connection')[1]['connection']['cloud_status'] ?? ''));
        strategy_ok(
            str_contains($honest, 'بسته') || str_contains($honest, 'تنظیم نشده') || str_contains($honest, 'آماده نیست'),
            'missing key/worker did not produce an honest Persian message: '.$honest
        );
        $greeting = $chat->greeting($chat->connection(), $chat->tools());
        strategy_ok(! str_contains($greeting, 'دور مدل زنده اجرا شد'), 'greeting claimed a live model round');
        echo "MISSING KEY/WORKER: honest message, llm_round false\n";
    } else {
        echo "KEYS OR WORKER PRESENT: still not claiming llm_round\n";
    }

    $mcp = (string) config('aibridge.mcp_default', 'off');
    strategy_ok($mcp === 'off', 'MCP default off');

    strategy_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn() === 1, 'C-100 missing');
    strategy_ok((int) ($proposalBefore['id'] ?? 0) === 1, 'proposal id 1 missing');
    strategy_ok(($proposalBefore['status'] ?? '') === 'proposed', 'proposal id 1 was not proposed before test');
} catch (Throwable $e) {
    $cleanup();
    strategy_fail($e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
}

$cleanup();

$restoredStrategyRow = pdo()->query("SELECT `value` FROM settings WHERE `key`='ai_provider_strategy'")->fetch();
if (is_array($originalStrategy) && array_key_exists('value', $originalStrategy)) {
    strategy_ok(is_array($restoredStrategyRow) && (string) $restoredStrategyRow['value'] === (string) $originalStrategy['value'], 'original ai_provider_strategy was not restored');
} else {
    strategy_ok($restoredStrategyRow === false, 'ai_provider_strategy was left stored after originally unset');
    strategy_ok(AiHostApiEngine::configuredProviderStrategy() === 'local_first', 'unset strategy after cleanup is not default local_first');
}

$restoredMode = (string) pdo()->query("SELECT `value` FROM settings WHERE `key`='ai_engine_mode'")->fetchColumn();
if (is_array($originalMode) && trim((string) $originalMode['value']) !== '') {
    strategy_ok($restoredMode === (string) $originalMode['value'], 'original ai_engine_mode was not restored');
}

$proposalAfter = pdo()->query('SELECT id, status, row_version FROM ai_action_proposals WHERE id=1 LIMIT 1')->fetch() ?: [];
strategy_ok(($proposalAfter['status'] ?? '') === ($proposalBefore['status'] ?? ''), 'proposal id 1 status changed');
strategy_ok(($proposalAfter['status'] ?? '') === 'proposed', 'proposal id 1 is not proposed after test');
strategy_ok((int) ($proposalAfter['row_version'] ?? 0) === (int) ($proposalBefore['row_version'] ?? -1), 'proposal id 1 row_version changed');

$leftUsers = User::query()->where('email', 'like', strtolower($tag).'%')->count();
strategy_ok($leftUsers === 0, 'temporary users were not cleaned');
strategy_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn() === 1, 'C-100 seed row missing after cleanup');
strategy_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_parties WHERE code='S-200'")->fetchColumn() === 1, 'S-200 seed row missing after cleanup');
strategy_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_items WHERE code='SKU-1'")->fetchColumn() === 1, 'SKU-1 seed row missing after cleanup');
strategy_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_warehouses WHERE code='WH-1'")->fetchColumn() === 1, 'WH-1 seed row missing after cleanup');
strategy_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn() === 1, 'INV-1 seed row missing after cleanup');
strategy_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_cash_accounts WHERE code='BNK-1'")->fetchColumn() === 1, 'BNK-1 seed row missing after cleanup');
strategy_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_checks WHERE check_no='CHK-100'")->fetchColumn() === 1, 'CHK-100 seed row missing after cleanup');
strategy_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_accounts WHERE code='1101'")->fetchColumn() === 1, '1101 seed row missing after cleanup');
strategy_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_accounts WHERE code='4101'")->fetchColumn() === 1, '4101 seed row missing after cleanup');
echo "SHELL PROVIDER STRATEGY TEST: PASS\n";
exit(0);
