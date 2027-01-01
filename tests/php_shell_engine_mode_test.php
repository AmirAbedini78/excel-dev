<?php
/**
 * P08 — one engine mode source of truth and honest worker status.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_engine_mode_test.php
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

function mode_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function mode_ok(bool $cond, string $msg): void
{
    if (! $cond) {
        mode_fail($msg);
    }
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
mode_ok($gateway->available(), 'root kernel mounted');
$gateway->kernel();

mode_ok((string) pdo()->query('SELECT DATABASE()')->fetchColumn() === 'exceldev_sor', 'engine mode test requires exceldev_sor');

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
mode_ok($admin !== null, 'super admin missing');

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

$original = pdo()->query("SELECT `key`,`value`,`encrypted` FROM settings WHERE `key`='ai_engine_mode'")->fetch();
$laravelBefore = null;
try {
    $laravelBefore = settings('aibridge_engine_mode');
} catch (Throwable) {
}

$createdUsers = [];
$createdNodeIds = [];
$tag = 'P08MODE'.strtoupper(bin2hex(random_bytes(3)));

$cleanup = static function () use ($original, $laravelBefore, &$createdUsers, &$createdNodeIds): void {
    foreach ($createdNodeIds as $nodeId) {
        pdo()->prepare('DELETE FROM ai_worker_nodes WHERE id=?')->execute([(int) $nodeId]);
    }
    $createdNodeIds = [];
    if (is_array($original) && trim((string) $original['value']) !== '') {
        setting_set('ai_engine_mode', (string) $original['value'], (int) $original['encrypted']);
    } else {
        setting_set('ai_engine_mode', 'auto', 0);
    }
    try {
        if ($laravelBefore === null) {
            settings()->forget('aibridge_engine_mode')->save();
        } else {
            settings(['aibridge_engine_mode' => $laravelBefore]);
        }
    } catch (Throwable) {
    }
    foreach ($createdUsers as $uid) {
        User::query()->whereKey($uid)->delete();
    }
};
register_shutdown_function(static function () use ($cleanup): void {
    $cleanup();
});

try {
    $nonAdmin = User::query()->create([
        'name' => $tag.' clerk',
        'email' => strtolower($tag).'.clerk@example.test',
        'password' => bcrypt('ModeTest!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => false,
        'access_api' => true,
    ]);
    $createdUsers[] = (int) $nonAdmin->id;

    [$denyStatus] = $api($nonAdmin, 'PUT', '/aibridge/connection', ['engine_mode' => 'host_api']);
    mode_ok($denyStatus === 403, "non-admin save returned $denyStatus");

    $chat = app(Modules\AiBridge\Services\AiBridgeChatService::class);
    $workerUrl = trim((string) config('aibridge.worker_url', env('EXCELDEV_AI_WORKER_URL', '')));

    foreach (['host_api', 'remote_worker', 'auto'] as $mode) {
        [$status, $body] = $api($admin, 'PUT', '/aibridge/connection', ['engine_mode' => $mode]);
        mode_ok($status === 200 && ! empty($body['ok']), "admin save $mode failed: ".json_encode($body, JSON_UNESCAPED_UNICODE));

        $fromDb = (string) pdo()->query("SELECT `value` FROM settings WHERE `key`='ai_engine_mode'")->fetchColumn();
        mode_ok($fromDb === $mode, "root settings table stored $fromDb, expected $mode");
        mode_ok(AiHostApiEngine::configuredModeRaw() === $mode, "AiHostApiEngine configuredModeRaw is ".AiHostApiEngine::configuredModeRaw()." after $mode");

        $laravelNow = null;
        try {
            $laravelNow = settings('aibridge_engine_mode');
        } catch (Throwable) {
        }
        mode_ok($laravelNow === $laravelBefore, 'shell Laravel aibridge_engine_mode must not remain a second store');

        $connection = $body['connection'] ?? [];
        mode_ok(($connection['stored_mode'] ?? '') === $mode, "stored_mode after save $mode is ".($connection['stored_mode'] ?? ''));
        mode_ok(($connection['configured_mode'] ?? '') === $mode, "configured_mode after save $mode is ".($connection['configured_mode'] ?? ''));
        mode_ok(($connection['engine_mode'] ?? '') === $mode, "displayed engine_mode after save $mode is ".($connection['engine_mode'] ?? ''));
        mode_ok(isset($connection['resolved_mode']), 'resolved_mode missing from connection');
        mode_ok(($connection['resolved_mode'] ?? '') === AiHostApiEngine::resolveMode(null) || ($connection['resolved_mode'] ?? '') === AiHostApiEngine::resolveMode(1), 'resolved_mode diverged from AiHostApiEngine');

        [$getStatus, $getBody] = $api($admin, 'GET', '/aibridge/connection');
        mode_ok($getStatus === 200, "GET connection returned $getStatus");
        $shown = $getBody['connection'] ?? [];
        mode_ok(($shown['engine_mode'] ?? '') === $mode, 'GET connection displayed a different mode than saved');
        mode_ok(($shown['configured_mode'] ?? '') === $mode, 'GET configured_mode diverged');
        mode_ok(($shown['stored_mode'] ?? '') === $mode, 'GET stored_mode diverged');

        $live = $chat->connection();
        mode_ok(($live['engine_mode'] ?? '') === $mode, 'chat connection engine_mode diverged');
        mode_ok(($live['stored_mode'] ?? '') === AiHostApiEngine::configuredModeRaw(), 'stored_mode diverged from root engine');
    }

    $nodeUid = strtolower($tag).'-hb';
    pdo()->prepare(
        "INSERT INTO ai_worker_nodes (workspace_id, token_id, node_uid, node_name, status, capabilities_json, last_seen_at, created_at, updated_at)
         VALUES (1, 0, ?, ?, 'online', ?, NOW(), NOW(), NOW())"
    )->execute([$nodeUid, $tag.' heartbeat', '["llm"]']);
    $createdNodeIds[] = (int) pdo()->lastInsertId();
    mode_ok($createdNodeIds[0] > 0, 'temporary workspace 1 worker node was not inserted');
    $wsHeartbeat = (string) pdo()->query('SELECT last_seen_at FROM ai_worker_nodes WHERE id='.$createdNodeIds[0])->fetchColumn();
    mode_ok($wsHeartbeat !== '', 'temporary worker heartbeat missing');

    $unscoped = $gateway->engineReadiness();
    mode_ok(array_key_exists('worker_heartbeat_at', $unscoped) && $unscoped['worker_heartbeat_at'] === null, 'missing workspace leaked another workspace heartbeat: '.json_encode($unscoped['worker_heartbeat_at'] ?? 'missing'));
    mode_ok(empty($unscoped['worker_healthy']), 'missing workspace treated worker as healthy');

    $scoped = $gateway->engineReadiness(1);
    mode_ok(($scoped['worker_heartbeat_at'] ?? null) === $wsHeartbeat, 'workspace 1 readiness did not return the scoped heartbeat');

    pdo()->prepare('DELETE FROM ai_worker_nodes WHERE id=?')->execute([$createdNodeIds[0]]);
    $createdNodeIds = [];
    $left = pdo()->prepare('SELECT COUNT(*) FROM ai_worker_nodes WHERE node_uid=?');
    $left->execute([$nodeUid]);
    mode_ok((int) $left->fetchColumn() === 0, 'temporary worker node was not deleted after heartbeat assertion');

    $ready = $unscoped;
    mode_ok(($ready['llm_round'] ?? true) === false, 'readiness claimed a live model round');
    mode_ok(array_key_exists('worker_healthy', $ready), 'readiness missing worker_healthy');
    mode_ok(array_key_exists('worker_heartbeat_at', $ready), 'readiness missing heartbeat');

    $connection = $chat->connection();
    if ($workerUrl === '') {
        mode_ok(empty($ready['worker_url_configured']), 'empty worker URL reported as configured');
        mode_ok(empty($ready['worker_ready']), 'empty worker URL treated as ready');
        mode_ok(empty($connection['worker_url_configured']), 'connection treated empty worker URL as configured');
        mode_ok(empty($connection['worker_ready']), 'connection treated empty worker URL as ready');
        mode_ok(empty($connection['worker_configured']), 'empty worker URL treated as configured');
        echo "WORKER URL EMPTY: not configured / not ready\n";
    } else {
        mode_ok(! empty($ready['worker_url_configured']), 'configured worker URL not reported');
        if (empty($ready['worker_healthy'])) {
            mode_ok(empty($ready['worker_ready']), 'worker URL alone treated as ready');
        }
    }

    if (empty($ready['worker_healthy'])) {
        mode_ok(empty($connection['worker_healthy']), 'unhealthy worker reported healthy');
        mode_ok(empty($connection['worker_ready']), 'unhealthy worker reported ready');
    }

    $greeting = $chat->greeting($connection, $chat->tools());
    mode_ok(str_contains($greeting, 'تأیید پیشنهاد اجرا نیست'), 'greeting lost approve/execute split');
    if ($workerUrl === '') {
        mode_ok(str_contains($greeting, 'تنظیم نشده') || str_contains($greeting, 'آماده نیست'), 'greeting claimed worker ready without URL');
    }
    mode_ok(! str_contains($greeting, 'دور مدل زنده اجرا شد'), 'greeting claimed a live model round');

    $mcp = (string) config('aibridge.mcp_default', 'off');
    mode_ok($mcp === 'off', 'MCP default off');

    mode_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn() === 1, 'C-100 missing');
} catch (Throwable $e) {
    $cleanup();
    mode_fail($e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
}

$cleanup();
$restored = (string) pdo()->query("SELECT `value` FROM settings WHERE `key`='ai_engine_mode'")->fetchColumn();
if (is_array($original) && trim((string) $original['value']) !== '') {
    mode_ok($restored === (string) $original['value'], 'original ai_engine_mode was not restored');
} else {
    mode_ok($restored === 'auto', 'live ai_engine_mode was not left at auto');
}
mode_ok(AiHostApiEngine::configuredModeRaw() === 'auto' || (is_array($original) && trim((string) $original['value']) !== '' && AiHostApiEngine::configuredModeRaw() === AiHostApiEngine::normalizeMode((string) $original['value'])), 'configured mode after cleanup is not auto');
mode_ok((int) pdo()->query("SELECT COUNT(*) FROM ai_worker_nodes WHERE node_uid LIKE 'p08mode%'")->fetchColumn() === 0, 'temporary worker node was not deleted');
mode_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn() === 1, 'C-100 seed row missing after cleanup');
mode_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_parties WHERE code='S-200'")->fetchColumn() === 1, 'S-200 seed row missing after cleanup');
mode_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_items WHERE code='SKU-1'")->fetchColumn() === 1, 'SKU-1 seed row missing after cleanup');
mode_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_warehouses WHERE code='WH-1'")->fetchColumn() === 1, 'WH-1 seed row missing after cleanup');
mode_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn() === 1, 'INV-1 seed row missing after cleanup');
mode_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_cash_accounts WHERE code='BNK-1'")->fetchColumn() === 1, 'BNK-1 seed row missing after cleanup');
mode_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_checks WHERE check_no='CHK-100'")->fetchColumn() === 1, 'CHK-100 seed row missing after cleanup');
mode_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_accounts WHERE code='1101'")->fetchColumn() === 1, '1101 seed row missing after cleanup');
mode_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_accounts WHERE code='4101'")->fetchColumn() === 1, '4101 seed row missing after cleanup');
echo "SHELL ENGINE MODE TEST: PASS\n";
exit(0);
