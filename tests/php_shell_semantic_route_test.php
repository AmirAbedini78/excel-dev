<?php
/**
 * R14 / ED-AI-020 — shell semantic route lookup/remember, job history, queue audit.
 * Semantic tools stay off the chat read allowlist. Feedback remains read-only.
 * No live model claim. Worker tokens already covered in R11.
 *
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_semantic_route_test.php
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

$cleanup = static function (): void {
};

function sr_fail(string $msg): void
{
    global $cleanup;
    if (is_callable($cleanup)) {
        $cleanup();
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function sr_ok(bool $cond, string $msg): void
{
    if (! $cond) {
        sr_fail($msg);
    }
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
sr_ok($gateway->available(), 'root kernel mounted');
$gateway->kernel();
sr_ok((string) pdo()->query('SELECT DATABASE()')->fetchColumn() === 'exceldev_sor', 'semantic route test requires exceldev_sor');
sr_ok((string) config('aibridge.mcp_default', 'off') === 'off', 'MCP default off');

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
sr_ok($admin !== null, 'super admin missing');

$http = function (User $user, string $method, string $uri, array $payload = []) use ($app, $kernel): array {
    $app['auth']->forgetGuards();
    $app['auth']->guard('web')->setUser($user);
    $app['auth']->guard('sanctum')->setUser($user);
    $server = [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        'CONTENT_TYPE' => 'application/json',
    ];
    $content = $method === 'GET' ? '' : json_encode($payload, JSON_UNESCAPED_UNICODE);
    $query = $method === 'GET' ? $payload : [];
    $request = Request::create('/api'.$uri, $method, $query, [], [], $server, $content);
    $response = $kernel->handle($request);

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: [], (string) $response->getContent()];
};

$binding = collect($gateway->bindings((int) $admin->id))->firstWhere('usable', true);
sr_ok((bool) $binding, 'admin mapping missing');
$actor = [
    'erpsmart_user_id' => (int) $admin->id,
    'workspace_id' => (int) $binding['workspace_id'],
    'company_id' => (int) $binding['company_id'],
];
$scope = [
    'workspace_id' => $actor['workspace_id'],
    'company_id' => $actor['company_id'],
];
$excelUserId = (int) ($binding['excel_user_id'] ?? 0);
sr_ok($excelUserId > 0, 'admin excel user missing');

$fixtureSql = [
    'C-100' => "SELECT COUNT(*) FROM acc_parties WHERE code='C-100'",
    'S-200' => "SELECT COUNT(*) FROM acc_parties WHERE code='S-200'",
    'SKU-1' => "SELECT COUNT(*) FROM acc_items WHERE code='SKU-1'",
    'WH-1' => "SELECT COUNT(*) FROM acc_warehouses WHERE code='WH-1'",
    'INV-1' => "SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'",
    'BNK-1' => "SELECT COUNT(*) FROM acc_cash_accounts WHERE code='BNK-1'",
    'CHK-100' => "SELECT COUNT(*) FROM acc_checks WHERE check_no='CHK-100'",
    '1101' => "SELECT COUNT(*) FROM acc_accounts WHERE code='1101'",
    '4101' => "SELECT COUNT(*) FROM acc_accounts WHERE code='4101'",
];
foreach ($fixtureSql as $code => $sql) {
    sr_ok((int) pdo()->query($sql)->fetchColumn() >= 1, $code.' fixture missing before test');
}

$proposalBefore = pdo()->query('SELECT id, status, row_version FROM ai_action_proposals WHERE id=1 LIMIT 1')->fetch() ?: [];
sr_ok((int) ($proposalBefore['id'] ?? 0) === 1, 'proposal id 1 missing');
$proposalCountBefore = (int) pdo()->query('SELECT COUNT(*) FROM ai_action_proposals')->fetchColumn();
$mappingCountBefore = (int) pdo()->query('SELECT COUNT(*) FROM shell_actor_bindings WHERE erpsmart_user_id='.(int) $admin->id." AND status='active'")->fetchColumn();

sr_ok(! in_array('semantic_route_lookup', AiBridgeFacade::ALLOWED_READ_TOOLS, true), 'semantic_route_lookup stays off chat read allowlist');
sr_ok(! in_array('semantic_route_remember', AiBridgeFacade::ALLOWED_READ_TOOLS, true), 'semantic_route_remember stays off chat read allowlist');
sr_ok(! in_array('semantic_route_feedback', AiBridgeFacade::ALLOWED_READ_TOOLS, true), 'semantic_route_feedback stays off chat read allowlist');
sr_ok(! in_array('semantic_route_lookup', config('aibridge.allowed_read_tools', []), true), 'shell config does not allowlist semantic_route_lookup');

$deniedRead = $gateway->scoped($actor, static function (): array {
    try {
        InProcessKernel::readTool('semantic_route_lookup', [
            'route_key' => str_repeat('a', 64),
            'planner_version' => AiToolRegistry::AI_ROUTE_PLANNER_VERSION,
            'contract_version' => AiToolRegistry::AI_ROUTE_CONTRACT_VERSION,
        ]);

        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
});
sr_ok(($deniedRead['ok'] ?? true) === false, 'semantic_route_lookup must not execute as a chat read');
sr_ok(($deniedRead['error'] ?? '') === 'tool_not_allowlisted', 'semantic_route_lookup read is tool_not_allowlisted');

$tag = 'R14SR'.strtoupper(bin2hex(random_bytes(3)));
$routeKey = hash('sha256', $tag.'-prompt');
$createdErp = [];
$createdExcel = [];
$createdJobs = [];
$createdConversations = [];
$createdRoutes = [];
$createdAudit = [];
$otherWorkspaceRouteId = 0;
$otherUserJobId = 0;

$cleanup = static function () use (
    &$createdErp,
    &$createdExcel,
    &$createdJobs,
    &$createdConversations,
    &$createdRoutes,
    &$createdAudit,
    &$otherWorkspaceRouteId,
    &$otherUserJobId,
    $tag,
    $routeKey,
    $actor
): void {
    foreach ($createdAudit as $id) {
        pdo()->prepare('DELETE FROM audit_logs WHERE id=?')->execute([(int) $id]);
    }
    foreach ($createdJobs as $id) {
        pdo()->prepare("DELETE FROM audit_logs WHERE action='ai.job.queued' AND entity_key='ai_jobs' AND record_id=?")->execute([(int) $id]);
        pdo()->prepare('DELETE FROM ai_jobs WHERE id=? AND prompt LIKE ?')->execute([(int) $id, '%'.$tag.'%']);
    }
    pdo()->prepare('DELETE FROM ai_jobs WHERE prompt LIKE ?')->execute(['%'.$tag.'%']);
    foreach ($createdConversations as $id) {
        pdo()->prepare('DELETE FROM ai_conversations WHERE id=? AND title LIKE ?')->execute([(int) $id, '%'.$tag.'%']);
    }
    pdo()->prepare('DELETE FROM ai_conversations WHERE title LIKE ?')->execute(['%'.$tag.'%']);
    pdo()->prepare('DELETE FROM ai_semantic_routes WHERE workspace_id=? AND route_key=?')->execute([(int) $actor['workspace_id'], $routeKey]);
    foreach ($createdRoutes as $id) {
        pdo()->prepare('DELETE FROM ai_semantic_routes WHERE id=?')->execute([(int) $id]);
    }
    if ($otherWorkspaceRouteId > 0) {
        pdo()->prepare('DELETE FROM ai_semantic_routes WHERE id=?')->execute([$otherWorkspaceRouteId]);
    }
    if ($otherUserJobId > 0) {
        pdo()->prepare('DELETE FROM ai_jobs WHERE id=? AND prompt LIKE ?')->execute([$otherUserJobId, '%'.$tag.'%']);
    }
    foreach ($createdErp as $id) {
        User::query()->whereKey((int) $id)->delete();
    }
    foreach ($createdExcel as $id) {
        pdo()->prepare('DELETE FROM users WHERE id=? AND email LIKE ?')->execute([(int) $id, strtolower($tag).'%']);
    }
};
register_shutdown_function(static function () use ($cleanup): void {
    $cleanup();
});

$remember = $gateway->scoped($actor, static function () use ($routeKey): array {
    return InProcessKernel::semanticRouteRemember([
        'route_key' => $routeKey,
        'planner_version' => AiToolRegistry::AI_ROUTE_PLANNER_VERSION,
        'contract_version' => AiToolRegistry::AI_ROUTE_CONTRACT_VERSION,
        'plan' => ['intent' => 'trial_balance'],
        'source' => 'admin',
    ]);
});
sr_ok(($remember['ok'] ?? false) === true, 'kernel remember ok');
sr_ok(($remember['llm_round'] ?? true) === false, 'remember llm_round false');
sr_ok(($remember['proposal_created'] ?? true) === false, 'remember proposal_created false');
sr_ok(($remember['cache_write'] ?? false) === true, 'remember is cache write');
sr_ok(($remember['source'] ?? '') === 'admin', 'remember source is admin, not llm_validated');
sr_ok((int) ($remember['result']['route_id'] ?? 0) > 0, 'remember stored route_id');
$createdRoutes[] = (int) $remember['result']['route_id'];

$lookup = $gateway->scoped($actor, static function () use ($routeKey): array {
    return InProcessKernel::semanticRouteLookup([
        'route_key' => $routeKey,
        'planner_version' => AiToolRegistry::AI_ROUTE_PLANNER_VERSION,
        'contract_version' => AiToolRegistry::AI_ROUTE_CONTRACT_VERSION,
    ]);
});
sr_ok(($lookup['ok'] ?? false) === true, 'kernel lookup ok');
sr_ok(($lookup['llm_round'] ?? true) === false, 'lookup llm_round false');
sr_ok(($lookup['result']['hit'] ?? false) === true, 'lookup hit after remember');
sr_ok((string) (($lookup['result']['plan']['intent'] ?? '')) === 'trial_balance', 'lookup returns the remembered plan');
sr_ok((int) ($lookup['result']['route_id'] ?? 0) === (int) $remember['result']['route_id'], 'lookup route_id matches remember');

$forgedKey = $gateway->scoped($actor, static function (): array {
    try {
        InProcessKernel::semanticRouteLookup([
            'route_key' => 'forged-not-hex',
            'planner_version' => AiToolRegistry::AI_ROUTE_PLANNER_VERSION,
            'contract_version' => AiToolRegistry::AI_ROUTE_CONTRACT_VERSION,
        ]);

        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
});
sr_ok(($forgedKey['ok'] ?? true) === false, 'forged route_key rejected');
sr_ok(($forgedKey['error'] ?? '') === 'semantic_route_key_invalid', 'forged route_key error');

$forgedPlanner = $gateway->scoped($actor, static function () use ($routeKey): array {
    try {
        InProcessKernel::semanticRouteRemember([
            'route_key' => $routeKey,
            'planner_version' => 'bad planner',
            'contract_version' => AiToolRegistry::AI_ROUTE_CONTRACT_VERSION,
            'plan' => ['intent' => 'trial_balance'],
            'source' => 'admin',
        ]);

        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
});
sr_ok(($forgedPlanner['error'] ?? '') === 'semantic_route_planner_invalid', 'forged planner_version rejected');

$forgedContract = $gateway->scoped($actor, static function () use ($routeKey): array {
    try {
        InProcessKernel::semanticRouteRemember([
            'route_key' => $routeKey,
            'planner_version' => AiToolRegistry::AI_ROUTE_PLANNER_VERSION,
            'contract_version' => 'erp read v1',
            'plan' => ['intent' => 'trial_balance'],
            'source' => 'admin',
        ]);

        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
});
sr_ok(($forgedContract['error'] ?? '') === 'semantic_route_contract_invalid', 'forged contract_version rejected');

$forgedPlanId = $gateway->scoped($actor, static function () use ($routeKey): array {
    try {
        InProcessKernel::semanticRouteRemember([
            'route_key' => $routeKey,
            'planner_version' => AiToolRegistry::AI_ROUTE_PLANNER_VERSION,
            'contract_version' => AiToolRegistry::AI_ROUTE_CONTRACT_VERSION,
            'plan' => ['intent' => 'party_ledger', 'query' => 'C-100', 'party_id' => 12],
            'source' => 'admin',
        ]);

        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
});
sr_ok(in_array((string) ($forgedPlanId['error'] ?? ''), ['semantic_plan_id_forbidden', 'semantic_plan_key_not_allowed'], true), 'plan *_id keys rejected');

$llmSource = $gateway->scoped($actor, static function () use ($routeKey): array {
    try {
        InProcessKernel::semanticRouteRemember([
            'route_key' => $routeKey,
            'planner_version' => AiToolRegistry::AI_ROUTE_PLANNER_VERSION,
            'contract_version' => AiToolRegistry::AI_ROUTE_CONTRACT_VERSION,
            'plan' => ['intent' => 'trial_balance'],
            'source' => 'llm_validated',
        ]);

        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
});
sr_ok(($llmSource['error'] ?? '') === 'semantic_route_source_invalid', 'shell remember rejects llm_validated source');

$otherWid = (int) pdo()->query('SELECT id FROM workspaces WHERE id<>'.(int) $actor['workspace_id'].' ORDER BY id LIMIT 1')->fetchColumn();
if ($otherWid < 1) {
    $otherWid = (int) $actor['workspace_id'] + 900000;
}
pdo()->prepare(
    "INSERT INTO ai_semantic_routes
     (workspace_id,route_key,planner_version,contract_version,plan_json,source,status,confidence,hit_count,success_count,failure_count,last_used_at,created_at,updated_at)
     VALUES (?,?,?,?,?,'admin','active',0.9,0,1,0,NOW(),NOW(),NOW())"
)->execute([
    $otherWid,
    $routeKey,
    AiToolRegistry::AI_ROUTE_PLANNER_VERSION,
    AiToolRegistry::AI_ROUTE_CONTRACT_VERSION,
    json_encode(['intent' => 'company_snapshot'], JSON_UNESCAPED_UNICODE),
]);
$otherWorkspaceRouteId = (int) pdo()->lastInsertId();
$createdRoutes[] = $otherWorkspaceRouteId;
$lookupAfterLeak = $gateway->scoped($actor, static function () use ($routeKey): array {
    return InProcessKernel::semanticRouteLookup([
        'route_key' => $routeKey,
        'planner_version' => AiToolRegistry::AI_ROUTE_PLANNER_VERSION,
        'contract_version' => AiToolRegistry::AI_ROUTE_CONTRACT_VERSION,
    ]);
});
sr_ok((string) (($lookupAfterLeak['result']['plan']['intent'] ?? '')) === 'trial_balance', 'lookup does not leak another workspace route');

[$httpRememberStatus, $httpRemember] = $http($admin, 'POST', '/aibridge/assistant/semantic-routes/remember', $scope + [
    'route_key' => $routeKey,
    'planner_version' => AiToolRegistry::AI_ROUTE_PLANNER_VERSION,
    'contract_version' => AiToolRegistry::AI_ROUTE_CONTRACT_VERSION,
    'plan' => ['intent' => 'trial_balance'],
    'source' => 'admin',
]);
sr_ok($httpRememberStatus === 200 && ! empty($httpRemember['ok']), 'HTTP remember '.$httpRememberStatus);
sr_ok(($httpRemember['llm_round'] ?? true) === false, 'HTTP remember llm_round false');
sr_ok(($httpRemember['source'] ?? '') === 'admin', 'HTTP remember source admin');

[$httpLookupStatus, $httpLookup] = $http($admin, 'POST', '/aibridge/assistant/semantic-routes/lookup', $scope + [
    'route_key' => $routeKey,
    'planner_version' => AiToolRegistry::AI_ROUTE_PLANNER_VERSION,
    'contract_version' => AiToolRegistry::AI_ROUTE_CONTRACT_VERSION,
]);
sr_ok($httpLookupStatus === 200 && ! empty($httpLookup['ok']), 'HTTP lookup '.$httpLookupStatus);
sr_ok(($httpLookup['hit'] ?? false) === true, 'HTTP lookup hit');
sr_ok((string) (($httpLookup['plan']['intent'] ?? '')) === 'trial_balance', 'HTTP lookup same plan');
sr_ok(($httpLookup['llm_round'] ?? true) === false, 'HTTP lookup llm_round false');

[$forgedHttpStatus, $forgedHttp] = $http($admin, 'POST', '/aibridge/assistant/semantic-routes/lookup', $scope + [
    'route_key' => 'zzzz',
    'planner_version' => AiToolRegistry::AI_ROUTE_PLANNER_VERSION,
    'contract_version' => AiToolRegistry::AI_ROUTE_CONTRACT_VERSION,
]);
sr_ok($forgedHttpStatus === 422, 'HTTP forged route_key rejected '.$forgedHttpStatus);
sr_ok(($forgedHttp['error'] ?? '') === 'semantic_route_key_invalid', 'HTTP forged route_key error');
sr_ok(($forgedHttp['hit'] ?? false) !== true, 'forged lookup did not hit');

$noAi = User::query()->create([
    'name' => $tag.' noai',
    'email' => strtolower($tag).'.noai@example.test',
    'password' => bcrypt('SemanticRoute!234'),
    'timezone' => 'Asia/Tehran',
    'date_format' => 'Y-m-d',
    'time_format' => 'H:i',
    'locale' => 'fa_IR',
    'super_admin' => false,
    'access_api' => true,
]);
$createdErp[] = (int) $noAi->id;
[$denyRemember] = $http($noAi, 'POST', '/aibridge/assistant/semantic-routes/remember', $scope + [
    'route_key' => $routeKey,
    'plan' => ['intent' => 'trial_balance'],
]);
[$denyLookup] = $http($noAi, 'POST', '/aibridge/assistant/semantic-routes/lookup', $scope + [
    'route_key' => $routeKey,
]);
[$denyList] = $http($noAi, 'GET', '/aibridge/assistant/semantic-routes', $scope);
sr_ok($denyRemember === 403, 'remember without ai.use returned '.$denyRemember);
sr_ok($denyLookup === 403, 'lookup without ai.use returned '.$denyLookup);
sr_ok($denyList === 403, 'list without ai.use returned '.$denyList);

$unmapped = User::query()->create([
    'name' => $tag.' unmapped',
    'email' => strtolower($tag).'.unmapped@example.test',
    'password' => bcrypt('SemanticRoute!234'),
    'timezone' => 'Asia/Tehran',
    'date_format' => 'Y-m-d',
    'time_format' => 'H:i',
    'locale' => 'fa_IR',
    'super_admin' => false,
    'access_api' => true,
]);
$createdErp[] = (int) $unmapped->id;
$unmapped->givePermissionTo('ai.use');
[$unmapStatus, $unmapBody] = $http($unmapped, 'POST', '/aibridge/assistant/semantic-routes/lookup', $scope + [
    'route_key' => $routeKey,
]);
sr_ok($unmapStatus === 403, 'unmapped lookup returned '.$unmapStatus);
sr_ok(! str_contains(json_encode($unmapBody, JSON_UNESCAPED_UNICODE) ?: '', $routeKey), 'unmapped lookup did not leak route_key');
sr_ok(! str_contains(json_encode($unmapBody, JSON_UNESCAPED_UNICODE) ?: '', 'trial_balance'), 'unmapped lookup did not leak plan');

$otherCompany = (int) $gateway->scoped($actor, static function () use ($actor): array {
    $id = (int) pdo()->query(
        'SELECT id FROM companies WHERE workspace_id='.(int) $actor['workspace_id'].' AND id<>'.(int) $actor['company_id'].' AND active=1 ORDER BY id LIMIT 1'
    )->fetchColumn();

    return ['id' => $id];
})['id'];
sr_ok($otherCompany > 0, 'second company exists for leak test');
[$wrongStatus, $wrongBody] = $http($admin, 'POST', '/aibridge/assistant/semantic-routes/lookup', [
    'workspace_id' => $actor['workspace_id'],
    'company_id' => $otherCompany,
    'route_key' => $routeKey,
]);
sr_ok(in_array($wrongStatus, [403, 422], true), 'wrong company lookup fail-closed HTTP '.$wrongStatus);
sr_ok(! str_contains(json_encode($wrongBody, JSON_UNESCAPED_UNICODE) ?: '', $routeKey), 'wrong company did not leak route_key');

[$missingStatus] = $http($admin, 'GET', '/aibridge/assistant/semantic-routes', []);
sr_ok(in_array($missingStatus, [403, 422], true), 'missing company list fail-closed HTTP '.$missingStatus);

[$chatStatus, $chatBody] = $http($admin, 'POST', '/aibridge/chat', $scope + [
    'message' => 'ابزار trial_balance '.$tag,
]);
sr_ok($chatStatus === 200 && ! empty($chatBody['ok']), 'shell chat queued HTTP '.$chatStatus.' '.json_encode($chatBody, JSON_UNESCAPED_UNICODE));
$jobId = (int) ($chatBody['job_id'] ?? 0);
sr_ok($jobId > 0, 'shell chat returned job_id');
$createdJobs[] = $jobId;
if (! empty($chatBody['conversation_id'])) {
    $createdConversations[] = (int) $chatBody['conversation_id'];
}
sr_ok(($chatBody['llm_round'] ?? true) === false, 'shell chat llm_round false');

$audit = pdo()->prepare("SELECT id, action, entity_key, record_id FROM audit_logs WHERE action='ai.job.queued' AND entity_key='ai_jobs' AND record_id=? LIMIT 1");
$audit->execute([$jobId]);
$auditRow = $audit->fetch() ?: [];
sr_ok((int) ($auditRow['id'] ?? 0) > 0, 'shell-queued job wrote ai.job.queued audit');
$createdAudit[] = (int) $auditRow['id'];

[$planeStatus, $plane] = $http($admin, 'GET', '/aibridge/assistant/plane', $scope);
sr_ok($planeStatus === 200 && ! empty($plane['ok']), 'plane HTTP '.$planeStatus);
sr_ok(($plane['llm_round'] ?? true) === false, 'plane llm_round false');
sr_ok(($plane['feedback_write'] ?? true) === false, 'plane feedback_write false');
sr_ok(is_array($plane['jobs'] ?? null), 'plane jobs list present');
$jobIds = array_map(static fn (array $row): int => (int) ($row['id'] ?? 0), $plane['jobs'] ?? []);
sr_ok(in_array($jobId, $jobIds, true), 'job history visible for mapped actor');
$historyJob = null;
foreach ($plane['jobs'] as $row) {
    if ((int) ($row['id'] ?? 0) === $jobId) {
        $historyJob = $row;
        break;
    }
}
sr_ok(is_array($historyJob), 'queued job is in history');
sr_ok(preg_match('/[۰-۹]/u', (string) ($historyJob['created_at_jalali'] ?? '')) === 1, 'job history date is Jalali with Persian digits');
$auditJobIds = array_map(static fn (array $row): int => (int) ($row['job_id'] ?? 0), $plane['queue_audit'] ?? []);
sr_ok(in_array($jobId, $auditJobIds, true), 'plane shows queue audit for queued job');
$routeKeys = array_map(static fn (array $row): string => (string) ($row['route_key'] ?? ''), $plane['semantic_routes'] ?? []);
sr_ok(in_array($routeKey, $routeKeys, true), 'plane lists remembered route for current workspace');
$encodedAudit = json_encode($plane['queue_audit'] ?? [], JSON_UNESCAPED_UNICODE) ?: '';
$encodedJobs = json_encode($plane['jobs'] ?? [], JSON_UNESCAPED_UNICODE) ?: '';
sr_ok(! str_contains($encodedAudit, 'ابزار trial_balance '.$tag), 'queue audit does not leak job prompt/args');
sr_ok(! str_contains($encodedJobs, 'ابزار trial_balance '.$tag), 'job history list does not leak job prompt/args');
sr_ok(! str_contains($encodedAudit, 'arguments'), 'queue audit does not include tool arguments');

[$jobStatus, $jobBody] = $http($admin, 'GET', '/aibridge/assistant/jobs/'.$jobId, $scope);
sr_ok($jobStatus === 200 && ! empty($jobBody['ok']), 'job detail HTTP '.$jobStatus);
sr_ok((int) (($jobBody['job']['id'] ?? 0)) === $jobId, 'job detail id matches');
sr_ok(($jobBody['job']['queue_audit']['action'] ?? '') === 'ai.job.queued', 'job detail shows queue audit action');
sr_ok(preg_match('/[۰-۹]/u', (string) ($jobBody['job']['created_at_jalali'] ?? '')) === 1, 'job detail date is Jalali');

[$forgedJobStatus, $forgedJob] = $http($admin, 'GET', '/aibridge/assistant/jobs/999999991', $scope);
sr_ok($forgedJobStatus === 404, 'forged job id rejected '.$forgedJobStatus);
sr_ok(($forgedJob['error'] ?? '') === 'job_not_found', 'forged job error');

$otherExcel = (int) pdo()->query('SELECT id FROM users WHERE id<>'.$excelUserId.' ORDER BY id LIMIT 1')->fetchColumn();
if ($otherExcel < 1) {
    pdo()->prepare("INSERT INTO users (name,email,status,is_platform_admin,role,created_at,updated_at) VALUES (?,?, 'active',0,'viewer',NOW(),NOW())")
        ->execute([$tag.' other', strtolower($tag).'.other@example.test']);
    $otherExcel = (int) pdo()->lastInsertId();
    $createdExcel[] = $otherExcel;
}
sr_ok($otherExcel > 0 && $otherExcel !== $excelUserId, 'other excel user exists for job leak test');
pdo()->prepare(
    "INSERT INTO ai_jobs (workspace_id,company_id,conversation_id,requested_by,job_type,prompt,status,priority,created_at,updated_at)
     VALUES (?,?,NULL,?, 'agent_chat', ?, 'queued', 100, NOW(), NOW())"
)->execute([(int) $actor['workspace_id'], (int) $actor['company_id'], $otherExcel, $tag.' other-user job']);
$otherUserJobId = (int) pdo()->lastInsertId();
[$otherJobStatus] = $http($admin, 'GET', '/aibridge/assistant/jobs/'.$otherUserJobId, $scope);
sr_ok($otherJobStatus === 404, 'other-user job id rejected '.$otherJobStatus);
[$planeAfterOther] = $http($admin, 'GET', '/aibridge/assistant/plane', $scope);
$planeAfterIds = array_map(static fn (array $row): int => (int) ($row['id'] ?? 0), $planeAfterOther['jobs'] ?? []);
sr_ok(! in_array($otherUserJobId, $planeAfterIds, true), 'job history does not leak other-user jobs');

[$feedbackWriteStatus] = $http($admin, 'POST', '/aibridge/assistant/feedback', $scope + [
    'rating' => 5,
    'comment' => $tag,
]);
sr_ok(in_array($feedbackWriteStatus, [404, 405], true), 'feedback write endpoint absent '.$feedbackWriteStatus);
$feedbackRoutes = file_get_contents($root.'/erpsmart/modules/AiBridge/routes/api.php');
sr_ok(! str_contains((string) $feedbackRoutes, 'assistant/feedback'), 'no feedback write route');
$home = file_get_contents($root.'/erpsmart/modules/Assistant/resources/js/views/AssistantHome.vue');
sr_ok(str_contains((string) $home, 'مسیر معنایی'), 'Assistant home has semantic route section');
sr_ok(str_contains((string) $home, 'ممیزی صف کار'), 'Assistant home has queue audit section');
sr_ok(str_contains((string) $home, 'clearPlaneForMissingScope()'), 'Vue clears history when company is empty');
sr_ok(str_contains((string) $home, 'برای دیدن تاریخچه کار و مسیر معنایی یک شرکت نگاشت‌شده انتخاب کنید.'), 'Vue empty history message is Persian');
sr_ok(! str_contains((string) $home, 'semantic_route_lookup'), 'Vue does not put semantic tools on the chat catalog');

$proposalAfter = pdo()->query('SELECT id, status, row_version FROM ai_action_proposals WHERE id=1 LIMIT 1')->fetch() ?: [];
sr_ok(($proposalAfter['status'] ?? '') === ($proposalBefore['status'] ?? ''), 'proposal id 1 status unchanged');
sr_ok((int) pdo()->query('SELECT COUNT(*) FROM ai_action_proposals')->fetchColumn() === $proposalCountBefore, 'remember/lookup did not create proposals');
sr_ok((int) pdo()->query('SELECT COUNT(*) FROM shell_actor_bindings WHERE erpsmart_user_id='.(int) $admin->id." AND status='active'")->fetchColumn() === $mappingCountBefore, 'admin mapping preserved');

foreach ($fixtureSql as $code => $sql) {
    sr_ok((int) pdo()->query($sql)->fetchColumn() >= 1, $code.' fixture missing after test');
}

$cleanup();
$leftoverRoutes = (int) pdo()->query("SELECT COUNT(*) FROM ai_semantic_routes WHERE route_key='".$routeKey."'")->fetchColumn();
$leftoverJobs = (int) pdo()->query("SELECT COUNT(*) FROM ai_jobs WHERE prompt LIKE '%".$tag."%'")->fetchColumn();
sr_ok($leftoverRoutes === 0, 'test semantic routes cleaned');
sr_ok($leftoverJobs === 0, 'test jobs cleaned');
sr_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn() >= 1, 'C-100 still present after cleanup');

echo "SEMANTIC ROUTE REMEMBER THEN LOOKUP: PASS\n";
echo "FORGED IDENTIFIERS REJECTED: PASS\n";
echo "JOB HISTORY VISIBLE: PASS\n";
echo "QUEUE AUDIT WRITTEN: PASS\n";
echo "FEEDBACK READ-ONLY: PASS\n";
echo "SEMANTIC TOOLS OFF CHAT ALLOWLIST: PASS\n";
echo "LLM_ROUND FALSE: PASS\n";
echo "PERMISSIONS FAIL CLOSED: PASS\n";
echo "SEEDS INTACT: PASS\n";
echo "CLEANUP: PASS\n";
echo "SHELL SEMANTIC ROUTE TEST: PASS\n";
exit(0);
