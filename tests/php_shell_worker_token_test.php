<?php
/**
 * R11 / ED-AI-009 — worker token once, prefix later, lease/heartbeat scoped.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_worker_token_test.php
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

/** @var callable|null */
$tokenCleanup = null;

function token_fail(string $msg): void
{
    global $tokenCleanup;
    if (is_callable($tokenCleanup)) {
        $tokenCleanup();
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function token_ok(bool $cond, string $msg): void
{
    if (! $cond) {
        token_fail($msg);
    }
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
token_ok($gateway->available(), 'root kernel mounted');
$gateway->kernel();

token_ok((string) pdo()->query('SELECT DATABASE()')->fetchColumn() === 'exceldev_sor', 'worker token test requires exceldev_sor');

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
token_ok($admin !== null, 'super admin missing');

$api = function (User $user, string $method, string $uri, array $data = []) use ($app, $kernel): array {
    $app['auth']->forgetGuards();
    $app['auth']->guard('web')->setUser($user);
    $app['auth']->guard('sanctum')->setUser($user);
    $request = Request::create('/api'.$uri, $method, [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ], $data ? json_encode($data) : null);
    $request->setUserResolver(static fn () => $user);
    $app->instance('request', $request);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: [], (string) $response->getContent()];
};

$createdUsers = [];
$createdTokenIds = [];
$createdNodeIds = [];
$createdJobIds = [];
$tag = 'R11TOK'.strtoupper(bin2hex(random_bytes(3)));
$proposalBefore = pdo()->query('SELECT id, status, row_version FROM ai_action_proposals WHERE id=1 LIMIT 1')->fetch() ?: [];
$tokenCountBefore = (int) pdo()->query('SELECT COUNT(*) FROM ai_worker_tokens')->fetchColumn();
$nodeCountBefore = (int) pdo()->query('SELECT COUNT(*) FROM ai_worker_nodes')->fetchColumn();

$tokenIdsBefore = array_map('intval', pdo()->query('SELECT id FROM ai_worker_tokens')->fetchAll(PDO::FETCH_COLUMN) ?: []);
$nodeIdsBefore = array_map('intval', pdo()->query('SELECT id FROM ai_worker_nodes')->fetchAll(PDO::FETCH_COLUMN) ?: []);

$cleanup = static function () use (&$createdUsers, &$createdTokenIds, &$createdNodeIds, &$createdJobIds, $tag, $tokenIdsBefore, $nodeIdsBefore): void {
    if (pdo()->inTransaction()) {
        pdo()->rollBack();
    }
    foreach ($createdJobIds as $jobId) {
        pdo()->prepare('DELETE FROM ai_jobs WHERE id=?')->execute([(int) $jobId]);
    }
    $createdJobIds = [];
    foreach ($createdNodeIds as $nodeId) {
        pdo()->prepare('DELETE FROM ai_worker_nodes WHERE id=?')->execute([(int) $nodeId]);
    }
    $createdNodeIds = [];
    foreach ($createdTokenIds as $tokenId) {
        pdo()->prepare('DELETE FROM ai_worker_tokens WHERE id=?')->execute([(int) $tokenId]);
    }
    $createdTokenIds = [];
    pdo()->prepare('DELETE FROM ai_jobs WHERE prompt LIKE ?')->execute([$tag.'%']);
    pdo()->prepare('DELETE FROM ai_worker_nodes WHERE node_uid LIKE ? OR node_name LIKE ?')->execute([strtolower($tag).'%', $tag.'%']);
    pdo()->prepare('DELETE FROM ai_worker_tokens WHERE label LIKE ?')->execute([$tag.'%']);
    pdo()->exec("DELETE FROM ai_worker_nodes WHERE node_uid LIKE 'r11%' OR node_name LIKE 'R11TOK%' OR node_name LIKE 'R11LEAD%'");
    pdo()->exec("DELETE FROM ai_worker_tokens WHERE label LIKE 'R11TOK%' OR label LIKE 'R11LEAD%'");
    foreach (pdo()->query('SELECT id FROM ai_worker_tokens')->fetchAll(PDO::FETCH_COLUMN) ?: [] as $tokenId) {
        if (! in_array((int) $tokenId, $tokenIdsBefore, true)) {
            pdo()->prepare('DELETE FROM ai_worker_tokens WHERE id=?')->execute([(int) $tokenId]);
        }
    }
    foreach (pdo()->query('SELECT id FROM ai_worker_nodes')->fetchAll(PDO::FETCH_COLUMN) ?: [] as $nodeId) {
        if (! in_array((int) $nodeId, $nodeIdsBefore, true)) {
            pdo()->prepare('DELETE FROM ai_worker_nodes WHERE id=?')->execute([(int) $nodeId]);
        }
    }
    foreach ($createdUsers as $uid) {
        User::query()->whereKey($uid)->delete();
    }
    $createdUsers = [];
    User::query()->where('email', 'like', strtolower($tag).'%')->delete();
};
$tokenCleanup = $cleanup;
register_shutdown_function(static function () use ($cleanup): void {
    $cleanup();
});

$payloadHasRaw = static function (string $raw, string $secret): bool {
    return $secret !== '' && str_contains($raw, $secret);
};

try {
    $nonAdmin = User::query()->create([
        'name' => $tag.' clerk',
        'email' => strtolower($tag).'.clerk@example.test',
        'password' => bcrypt('WorkerToken!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => false,
        'access_api' => true,
    ]);
    $createdUsers[] = (int) $nonAdmin->id;

    [$denyList] = $api($nonAdmin, 'GET', '/aibridge/workers');
    token_ok($denyList === 403, "non-admin worker list returned $denyList");
    [$denyCreate] = $api($nonAdmin, 'POST', '/aibridge/workers/tokens', ['label' => $tag.' denied']);
    token_ok($denyCreate === 403, "non-admin token create returned $denyCreate");
    [$denyRevoke] = $api($nonAdmin, 'POST', '/aibridge/workers/tokens/1/revoke');
    token_ok($denyRevoke === 403, "non-admin token revoke returned $denyRevoke");

    [$createStatus, $createBody, $createRaw] = $api($admin, 'POST', '/aibridge/workers/tokens', [
        'label' => $tag.' Local AI Worker',
        'worker_type' => 'ollama',
    ]);
    token_ok($createStatus === 200 && ! empty($createBody['ok']), 'admin token create failed: '.json_encode($createBody, JSON_UNESCAPED_UNICODE));
    $rawToken = (string) ($createBody['token'] ?? '');
    token_ok(preg_match('/^aiw_[0-9a-f]{48}$/', $rawToken) === 1, 'create response did not show a one-time aiw_ token');
    token_ok(! empty($createBody['token_shown_once']), 'create response missing token_shown_once');
    token_ok(($createBody['llm_round'] ?? true) === false, 'create payload claimed llm_round');
    token_ok((int) ($createBody['workspace_id'] ?? 0) === 1, 'super-admin token was not scoped to workspace 1');

    $row = pdo()->prepare('SELECT id, workspace_id, label, token_prefix, token_hash, capabilities_json, active FROM ai_worker_tokens WHERE label=? ORDER BY id DESC LIMIT 1');
    $row->execute([$tag.' Local AI Worker']);
    $stored = $row->fetch(PDO::FETCH_ASSOC) ?: [];
    token_ok($stored !== [], 'created token row missing');
    $createdTokenIds[] = (int) $stored['id'];
    token_ok((int) $stored['workspace_id'] === 1, 'token stored outside workspace 1');
    token_ok((string) $stored['token_hash'] === hash('sha256', $rawToken), 'DB token_hash is not sha256 of the raw token');
    token_ok((string) $stored['token_hash'] !== $rawToken, 'DB stored the raw token');
    token_ok((string) $stored['token_prefix'] === substr($rawToken, 0, 12), 'DB prefix diverged from the raw token');
    token_ok(! str_contains((string) $stored['token_hash'], $rawToken), 'hash column contained the raw token');
    $caps = json_decode((string) ($stored['capabilities_json'] ?? '[]'), true);
    token_ok($caps === ['llm', 'rag', 'forecast'], 'ollama token capabilities diverged from original');

    $listed = $createBody['tokens'] ?? [];
    $found = null;
    foreach ($listed as $item) {
        if ((int) ($item['id'] ?? 0) === (int) $stored['id']) {
            $found = $item;
            break;
        }
    }
    token_ok(is_array($found), 'create response list missing the new token');
    token_ok(($found['token_prefix'] ?? '') === $stored['token_prefix'], 'create list prefix mismatch');
    token_ok(! isset($found['token']) && ! isset($found['token_hash']), 'create list included raw token or hash');
    $createWithoutOnce = $createBody;
    unset($createWithoutOnce['token']);
    token_ok(! $payloadHasRaw(json_encode($createWithoutOnce, JSON_UNESCAPED_UNICODE) ?: '', $rawToken), 'create list payload repeated the raw token');

    [$listStatus, $listBody, $listRaw] = $api($admin, 'GET', '/aibridge/workers');
    token_ok($listStatus === 200 && ! empty($listBody['ok']), "admin worker list returned $listStatus");
    token_ok(! isset($listBody['token']), 'subsequent GET included a raw token field');
    token_ok(! $payloadHasRaw($listRaw, $rawToken), 'subsequent GET leaked the raw token');
    token_ok(! str_contains($listRaw, (string) $stored['token_hash']), 'subsequent GET leaked the token hash');
    $listFound = null;
    foreach (($listBody['tokens'] ?? []) as $item) {
        if ((int) ($item['id'] ?? 0) === (int) $stored['id']) {
            $listFound = $item;
            break;
        }
    }
    $listedIds = array_map(static fn ($item) => (int) ($item['id'] ?? 0), is_array($listBody['tokens'] ?? null) ? $listBody['tokens'] : []);
    token_ok(is_array($listFound), 'subsequent list missing created token id '.(int) $stored['id'].' listed='.json_encode($listedIds).' workspace='.(int) ($listBody['workspace_id'] ?? 0));
    token_ok(($listFound['token_prefix'] ?? '') === $stored['token_prefix'], 'subsequent list prefix mismatch');
    token_ok(($listFound['label'] ?? '') === $tag.' Local AI Worker', 'subsequent list label mismatch');
    token_ok(! empty($listFound['active']), 'new token was not listed as active');
    token_ok(! isset($listFound['token']) && ! isset($listFound['token_hash']), 'list row included raw token or hash');
    token_ok(($listBody['llm_round'] ?? true) === false, 'worker list claimed llm_round');

    $workerUrl = trim((string) config('aibridge.worker_url', env('EXCELDEV_AI_WORKER_URL', '')));
    if ($workerUrl === '') {
        token_ok(empty($listBody['worker_url_configured']), 'empty worker URL reported as configured');
        token_ok(empty($listBody['worker_ready']), 'empty worker URL treated as ready');
        token_ok(empty($listBody['worker_healthy']), 'empty worker URL treated as healthy');
        token_ok(str_contains((string) ($listBody['worker_status'] ?? ''), 'تنظیم نشده'), 'empty worker URL status was not honest');
        echo "WORKER URL EMPTY: not configured / not ready\n";
    } else {
        token_ok(! empty($listBody['worker_url_configured']), 'configured worker URL not reported');
        if (empty($listBody['heartbeat_evidence'])) {
            token_ok(empty($listBody['worker_ready']), 'worker URL without heartbeat treated as ready');
        }
    }

    $nodeUid = strtolower($tag).'-hb';
    $foreignSeen = '2026-01-02 03:04:05';
    pdo()->prepare(
        "INSERT INTO ai_worker_nodes (workspace_id, token_id, node_uid, node_name, status, capabilities_json, last_seen_at, created_at, updated_at)
         VALUES (1, ?, ?, ?, 'online', ?, NOW(), NOW(), NOW())"
    )->execute([(int) $stored['id'], $nodeUid, $tag.' heartbeat', '["llm"]']);
    $createdNodeIds[] = (int) pdo()->lastInsertId();
    $wsHeartbeat = (string) pdo()->query('SELECT last_seen_at FROM ai_worker_nodes WHERE id='.$createdNodeIds[0])->fetchColumn();
    token_ok($wsHeartbeat !== '', 'temporary worker heartbeat missing');

    pdo()->prepare(
        "INSERT INTO ai_worker_nodes (workspace_id, token_id, node_uid, node_name, status, capabilities_json, last_seen_at, created_at, updated_at)
         VALUES (999, 0, ?, ?, 'online', ?, ?, NOW(), NOW())"
    )->execute([strtolower($tag).'-foreign', $tag.' foreign heartbeat', '["llm"]', $foreignSeen]);
    $createdNodeIds[] = (int) pdo()->lastInsertId();

    $unscoped = $gateway->engineReadiness();
    token_ok(array_key_exists('worker_heartbeat_at', $unscoped) && $unscoped['worker_heartbeat_at'] === null, 'missing workspace leaked another workspace heartbeat: '.json_encode($unscoped['worker_heartbeat_at'] ?? 'missing'));
    token_ok(empty($unscoped['worker_healthy']), 'missing workspace treated worker as healthy');
    token_ok(($unscoped['llm_round'] ?? true) === false, 'unscoped readiness claimed llm_round');

    [$unmappedStatus, $unmappedBody, $unmappedRaw] = $api($nonAdmin, 'GET', '/aibridge/workers');
    token_ok($unmappedStatus === 403, "unmapped worker list returned $unmappedStatus");
    token_ok(! str_contains($unmappedRaw, $wsHeartbeat), 'unmapped worker list leaked workspace heartbeat');
    token_ok(! str_contains($unmappedRaw, $foreignSeen), 'unmapped worker list leaked foreign heartbeat');
    token_ok(! isset($unmappedBody['workers']) && ! isset($unmappedBody['tokens']), 'unmapped worker list returned catalog rows');

    [$scopedStatus, $scopedBody, $scopedRaw] = $api($admin, 'GET', '/aibridge/workers');
    token_ok($scopedStatus === 200, "scoped worker list returned $scopedStatus");
    $nodeNames = array_map(static fn ($row) => (string) ($row['node_name'] ?? ''), $scopedBody['workers'] ?? []);
    token_ok(in_array($tag.' heartbeat', $nodeNames, true), 'mapped workspace 1 list missed its heartbeat node');
    token_ok(! in_array($tag.' foreign heartbeat', $nodeNames, true), 'workspace 1 list leaked another workspace node');
    token_ok(! str_contains($scopedRaw, $foreignSeen), 'workspace 1 list leaked another workspace heartbeat');
    token_ok(! str_contains($scopedRaw, 'lease_hash') && ! str_contains($scopedRaw, 'lease_token'), 'worker list leaked lease secrets');
    token_ok(! $payloadHasRaw($scopedRaw, $rawToken), 'scoped list leaked the raw token');

    $excelUserId = (int) pdo()->query('SELECT excel_user_id FROM shell_actor_bindings WHERE erpsmart_user_id='.(int) $admin->id." AND status='active' ORDER BY id LIMIT 1")->fetchColumn();
    token_ok($excelUserId > 0, 'admin excel user missing for lease fixture');
    pdo()->prepare(
        "INSERT INTO ai_jobs (workspace_id, company_id, requested_by, job_type, prompt, status, worker_node_id, lease_hash, leased_at, lease_expires_at, created_at, updated_at)
         VALUES (1, 1, ?, 'agent_chat', ?, 'leased', ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 180 SECOND), NOW(), NOW())"
    )->execute([$excelUserId, $tag.' leased job', $createdNodeIds[0], hash('sha256', 'lease-secret-'.$tag)]);
    $createdJobIds[] = (int) pdo()->lastInsertId();

    [$leaseStatus, $leaseBody, $leaseRaw] = $api($admin, 'GET', '/aibridge/workers');
    token_ok($leaseStatus === 200, "lease list returned $leaseStatus");
    $leaseIds = array_map(static fn ($row) => (int) ($row['id'] ?? 0), $leaseBody['leases'] ?? []);
    token_ok(in_array($createdJobIds[0], $leaseIds, true), 'workspace 1 lease list missed the temporary leased job');
    token_ok(! str_contains($leaseRaw, 'lease_hash') && ! str_contains($leaseRaw, hash('sha256', 'lease-secret-'.$tag)), 'lease list leaked lease_hash');

    [$revokeStatus, $revokeBody, $revokeRaw] = $api($admin, 'POST', '/aibridge/workers/tokens/'.(int) $stored['id'].'/revoke');
    token_ok($revokeStatus === 200 && ! empty($revokeBody['ok']), "admin revoke returned $revokeStatus");
    token_ok(! $payloadHasRaw($revokeRaw, $rawToken), 'revoke payload leaked the raw token');
    $active = (int) pdo()->query('SELECT active FROM ai_worker_tokens WHERE id='.(int) $stored['id'])->fetchColumn();
    token_ok($active === 0, 'revoked token stayed active');
    $nodeStatus = (string) pdo()->query('SELECT status FROM ai_worker_nodes WHERE id='.$createdNodeIds[0])->fetchColumn();
    token_ok($nodeStatus === 'offline', 'revoke did not mark the token node offline');

    [$againStatus, $againBody] = $api($admin, 'GET', '/aibridge/workers');
    token_ok($againStatus === 200, "list after revoke returned $againStatus");
    foreach (($againBody['tokens'] ?? []) as $item) {
        if ((int) ($item['id'] ?? 0) === (int) $stored['id']) {
            token_ok(empty($item['active']), 'revoked token still listed as active');
        }
    }

    token_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn() === 1, 'C-100 missing');
} catch (Throwable $e) {
    $cleanup();
    token_fail($e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
}

$cleanup();
token_ok((int) pdo()->query('SELECT COUNT(*) FROM ai_worker_tokens WHERE label LIKE '.pdo()->quote($tag.'%'))->fetchColumn() === 0, 'temporary tokens were not deleted');
token_ok((int) pdo()->query("SELECT COUNT(*) FROM ai_worker_tokens WHERE label LIKE 'R11TOK%' OR label LIKE 'R11LEAD%'")->fetchColumn() === 0, 'R11TOK/R11LEAD tokens remained');
token_ok((int) pdo()->query('SELECT COUNT(*) FROM ai_worker_nodes WHERE node_uid LIKE '.pdo()->quote(strtolower($tag).'%'))->fetchColumn() === 0, 'temporary nodes were not deleted');
token_ok((int) pdo()->query("SELECT COUNT(*) FROM ai_worker_nodes WHERE node_uid LIKE 'r11%' OR node_name LIKE 'R11TOK%' OR node_name LIKE 'R11LEAD%'")->fetchColumn() === 0, 'R11TOK/R11LEAD nodes remained');
token_ok((int) pdo()->query('SELECT COUNT(*) FROM ai_jobs WHERE prompt LIKE '.pdo()->quote($tag.'%'))->fetchColumn() === 0, 'temporary jobs were not deleted');
token_ok(User::query()->where('email', 'like', strtolower($tag).'%')->count() === 0, 'temporary users were not cleaned');
token_ok((int) pdo()->query('SELECT COUNT(*) FROM ai_worker_tokens')->fetchColumn() === $tokenCountBefore, 'live token count changed');
token_ok((int) pdo()->query('SELECT COUNT(*) FROM ai_worker_nodes')->fetchColumn() === $nodeCountBefore, 'live node count changed');

$proposalAfter = pdo()->query('SELECT id, status, row_version FROM ai_action_proposals WHERE id=1 LIMIT 1')->fetch() ?: [];
token_ok(($proposalAfter['status'] ?? '') === ($proposalBefore['status'] ?? ''), 'proposal id 1 status changed');
token_ok((int) ($proposalAfter['row_version'] ?? 0) === (int) ($proposalBefore['row_version'] ?? -1), 'proposal id 1 row_version changed');

token_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn() === 1, 'C-100 seed row missing after cleanup');
token_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_parties WHERE code='S-200'")->fetchColumn() === 1, 'S-200 seed row missing after cleanup');
token_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_items WHERE code='SKU-1'")->fetchColumn() === 1, 'SKU-1 seed row missing after cleanup');
token_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_warehouses WHERE code='WH-1'")->fetchColumn() === 1, 'WH-1 seed row missing after cleanup');
token_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn() === 1, 'INV-1 seed row missing after cleanup');
token_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_cash_accounts WHERE code='BNK-1'")->fetchColumn() === 1, 'BNK-1 seed row missing after cleanup');
token_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_checks WHERE check_no='CHK-100'")->fetchColumn() === 1, 'CHK-100 seed row missing after cleanup');
token_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_accounts WHERE code='1101'")->fetchColumn() === 1, '1101 seed row missing after cleanup');
token_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_accounts WHERE code='4101'")->fetchColumn() === 1, '4101 seed row missing after cleanup');
echo "SHELL WORKER TOKEN TEST: PASS\n";
exit(0);
