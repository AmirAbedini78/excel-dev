<?php
/**
 * R15 / ED-AI-022 — protected copilot roles on the shell without Intelligent Home.
 * Role is experience-only and never grants permission. Operator still requires a proposal.
 * Supervisor autonomy stays inactive. No live model claim.
 *
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_copilot_role_test.php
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
use Spatie\Permission\Models\Permission;

$cleanup = static function (): void {
};

function cr_fail(string $msg): void
{
    global $cleanup;
    if (is_callable($cleanup)) {
        $cleanup();
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function cr_ok(bool $cond, string $msg): void
{
    if (! $cond) {
        cr_fail($msg);
    }
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
cr_ok($gateway->available(), 'root kernel mounted');
$gateway->kernel();
cr_ok((string) pdo()->query('SELECT DATABASE()')->fetchColumn() === 'exceldev_sor', 'copilot role test requires exceldev_sor');
cr_ok((string) config('aibridge.mcp_default', 'off') === 'off', 'MCP default off');

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
cr_ok($admin !== null, 'super admin missing');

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
cr_ok((bool) $binding, 'admin mapping missing');
$actor = [
    'erpsmart_user_id' => (int) $admin->id,
    'workspace_id' => (int) $binding['workspace_id'],
    'company_id' => (int) $binding['company_id'],
];
$scope = [
    'workspace_id' => $actor['workspace_id'],
    'company_id' => $actor['company_id'],
];
$cid = (int) $actor['company_id'];
$wid = (int) $actor['workspace_id'];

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
    cr_ok((int) pdo()->query($sql)->fetchColumn() >= 1, $code.' fixture missing before test');
}

$mapping88 = pdo()->query('SELECT id, erpsmart_user_id, excel_user_id, workspace_id, company_id, status FROM shell_actor_bindings WHERE id=88')->fetch() ?: [];
cr_ok((int) ($mapping88['id'] ?? 0) === 88, 'mapped admin binding 88 missing before test');
cr_ok(($mapping88['status'] ?? '') === 'active', 'mapped admin binding 88 not active before test');

$proposalCountBefore = (int) pdo()->query('SELECT COUNT(*) FROM ai_action_proposals')->fetchColumn();
$salesCountBefore = (int) pdo()->query("SELECT COUNT(*) FROM acc_sales_docs WHERE company_id=$cid")->fetchColumn();
$voucherCountBefore = (int) pdo()->query("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid")->fetchColumn();
$stockCountBefore = (int) pdo()->query('SELECT COUNT(*) FROM acc_inventory_docs WHERE company_id='.$cid)->fetchColumn();

$tag = 'R15CR'.strtoupper(bin2hex(random_bytes(3)));
$createdErp = [];
$createdExcel = [];
$createdRoles = [];
$createdMembers = [];
$createdBindings = [];
$createdJobs = [];
$createdConversations = [];
$createdProposals = [];

$cleanup = static function () use (
    &$createdErp,
    &$createdExcel,
    &$createdRoles,
    &$createdMembers,
    &$createdBindings,
    &$createdJobs,
    &$createdConversations,
    &$createdProposals,
    $tag,
    $actor,
    $gateway
): void {
    foreach ($createdProposals as $id) {
        pdo()->prepare('DELETE FROM shell_proposal_transitions WHERE proposal_id=?')->execute([(int) $id]);
        pdo()->prepare('DELETE FROM ai_action_proposals WHERE id=?')->execute([(int) $id]);
    }
    pdo()->prepare('DELETE FROM ai_action_proposals WHERE summary LIKE ?')->execute(['%'.$tag.'%']);
    foreach ($createdJobs as $id) {
        pdo()->prepare("DELETE FROM audit_logs WHERE action='ai.job.queued' AND entity_key='ai_jobs' AND record_id=?")->execute([(int) $id]);
        pdo()->prepare('DELETE FROM ai_jobs WHERE id=?')->execute([(int) $id]);
    }
    pdo()->prepare('DELETE FROM ai_jobs WHERE prompt LIKE ?')->execute(['%'.$tag.'%']);
    foreach ($createdConversations as $id) {
        pdo()->prepare('DELETE FROM ai_conversations WHERE id=?')->execute([(int) $id]);
    }
    pdo()->prepare('DELETE FROM ai_conversations WHERE title LIKE ?')->execute(['%'.$tag.'%']);
    foreach ($createdBindings as $id) {
        pdo()->prepare('DELETE FROM shell_actor_bindings WHERE id=?')->execute([(int) $id]);
    }
    foreach ($createdMembers as $id) {
        pdo()->prepare('DELETE FROM workspace_members WHERE id=?')->execute([(int) $id]);
    }
    foreach ($createdRoles as $id) {
        pdo()->prepare('DELETE FROM workspace_role_permissions WHERE role_id=?')->execute([(int) $id]);
        pdo()->prepare('DELETE FROM workspace_roles WHERE id=?')->execute([(int) $id]);
    }
    foreach ($createdExcel as $id) {
        pdo()->prepare('DELETE FROM users WHERE id=? AND email LIKE ?')->execute([(int) $id, strtolower($tag).'%']);
    }
    foreach ($createdErp as $id) {
        User::query()->whereKey((int) $id)->delete();
    }
    try {
        $gateway->scoped($actor, static function (): array {
            \Modules\AiBridge\Support\CopilotRolePlane::forgetStored();

            return ['ok' => true];
        });
    } catch (Throwable) {
    }
};
register_shutdown_function(static function () use ($cleanup): void {
    $cleanup();
});

$app['auth']->guard('web')->setUser($admin);
$app['auth']->guard('sanctum')->setUser($admin);
$gateway->scoped($actor, static function (): array {
    \Modules\AiBridge\Support\CopilotRolePlane::forgetStored();

    return ['ok' => true];
});

fwrite(STDERR, "listing roles\n");
[$listStatus, $listed] = $http($admin, 'GET', '/aibridge/assistant/copilot-roles', $scope);
cr_ok($listStatus === 200 && ! empty($listed['ok']), 'list roles HTTP '.$listStatus.' '.json_encode($listed, JSON_UNESCAPED_UNICODE));
cr_ok(($listed['role'] ?? '') === 'assistant', 'default role is assistant');
cr_ok(($listed['default_role'] ?? '') === 'assistant', 'declared default assistant');
cr_ok(($listed['grants_permission'] ?? true) === false, 'list grants_permission false');
cr_ok(($listed['experience_only'] ?? false) === true, 'list experience_only');
cr_ok(($listed['llm_round'] ?? true) === false, 'list llm_round false');
cr_ok(($listed['intelligent_home'] ?? true) === false, 'list does not claim Intelligent Home');
cr_ok(($listed['intelligent_home_claimed'] ?? true) === false, 'list intelligent_home_claimed false');
cr_ok(($listed['mvp_b_semantic_acceptance'] ?? true) === false, 'MVP-B semantic acceptance not claimed');
cr_ok(($listed['live_model'] ?? true) === false, 'live model not claimed');
cr_ok(($listed['supervisor']['selectable'] ?? true) === false, 'supervisor not selectable');
cr_ok(($listed['supervisor']['active'] ?? true) === false, 'supervisor not active');
cr_ok(($listed['supervisor']['status'] ?? '') === 'NEXT', 'supervisor marked NEXT');
$roleIds = array_map(static fn (array $row): string => (string) ($row['id'] ?? ''), $listed['roles'] ?? []);
cr_ok(in_array('assistant', $roleIds, true), 'assistant listed');
cr_ok(in_array('analyst', $roleIds, true), 'analyst listed');
cr_ok(in_array('operator', $roleIds, true), 'operator listed');
cr_ok(in_array('supervisor', $roleIds, true), 'supervisor shown as NEXT');
cr_ok(($listed['operator']['proposal_required'] ?? false) === true, 'operator still proposal-required');
cr_ok(($listed['operator']['approve_is_not_execute'] ?? false) === true, 'approve is not execute');
cr_ok(($listed['operator']['execute_from_chat'] ?? true) === false, 'operator cannot execute from chat');

$spatieBefore = $admin->getPermissionNames()->all();
sort($spatieBefore);
$rootBefore = $gateway->scoped($actor, static function (): array {
    return ['permissions' => array_values((array) (\InProcessKernel::boundScope()['permissions'] ?? []))];
})['permissions'];
sort($rootBefore);

[$analystStatus, $analyst] = $http($admin, 'POST', '/aibridge/assistant/copilot-role', $scope + ['role' => 'analyst']);
cr_ok($analystStatus === 200 && ! empty($analyst['ok']), 'select analyst HTTP '.$analystStatus);
cr_ok(($analyst['role'] ?? '') === 'analyst', 'selected analyst');
cr_ok(($analyst['grants_permission'] ?? true) === false, 'analyst grants_permission false');
cr_ok(($analyst['permissions_unchanged'] ?? false) === true, 'analyst permissions_unchanged');
cr_ok(($analyst['llm_round'] ?? true) === false, 'analyst select llm_round false');

[$operatorStatus, $operator] = $http($admin, 'POST', '/aibridge/assistant/copilot-role', $scope + ['role' => 'operator']);
cr_ok($operatorStatus === 200 && ($operator['role'] ?? '') === 'operator', 'select operator');
cr_ok(($operator['grants_permission'] ?? true) === false, 'operator grants_permission false');

$admin->refresh();
$spatieAfter = $admin->getPermissionNames()->all();
sort($spatieAfter);
cr_ok($spatieAfter === $spatieBefore, 'selecting operator did not add Spatie permissions');
$rootAfter = $gateway->scoped($actor, static function (): array {
    return ['permissions' => array_values((array) (\InProcessKernel::boundScope()['permissions'] ?? []))];
})['permissions'];
sort($rootAfter);
cr_ok($rootAfter === $rootBefore, 'selecting operator did not add root permissions');

[$persistStatus, $persisted] = $http($admin, 'GET', '/aibridge/assistant/copilot-roles', $scope);
cr_ok($persistStatus === 200 && ($persisted['role'] ?? '') === 'operator', 'operator selection persisted for mapped actor');

[$supStatus, $supBody] = $http($admin, 'POST', '/aibridge/assistant/copilot-role', $scope + ['role' => 'supervisor']);
cr_ok($supStatus === 422, 'supervisor activation rejected HTTP '.$supStatus);
cr_ok(($supBody['error'] ?? '') === 'copilot_role_supervisor_blocked', 'supervisor error code');
[$stillStatus, $still] = $http($admin, 'GET', '/aibridge/assistant/copilot-roles', $scope);
cr_ok(($still['role'] ?? '') === 'operator', 'rejected supervisor did not change current role');

[$unknownStatus, $unknownBody] = $http($admin, 'POST', '/aibridge/assistant/copilot-role', $scope + ['role' => 'ceo']);
cr_ok($unknownStatus === 422, 'unknown role rejected HTTP '.$unknownStatus);
cr_ok(($unknownBody['error'] ?? '') === 'copilot_role_unknown', 'unknown role error');

[$analystAgainStatus] = $http($admin, 'POST', '/aibridge/assistant/copilot-role', $scope + ['role' => 'analyst']);
cr_ok($analystAgainStatus === 200, 'reselect analyst');
fwrite(STDERR, "analyst chat\n");
[$analystChatStatus, $analystChat] = $http($admin, 'POST', '/aibridge/chat', $scope + [
    'message' => 'یافته‌های ریسک '.$tag,
]);
cr_ok($analystChatStatus === 200 && ! empty($analystChat['ok']), 'analyst chat HTTP '.$analystChatStatus);
cr_ok(($analystChat['copilot_role'] ?? '') === 'analyst', 'analyst chat reports role');
cr_ok(($analystChat['llm_round'] ?? true) === false, 'analyst chat llm_round false');
cr_ok(($analystChat['proposal_created'] ?? true) === false, 'analyst findings chat does not create proposal');
cr_ok(($analystChat['grants_permission'] ?? true) === false, 'analyst chat grants_permission false');
$analystReply = (string) ($analystChat['reply'] ?? '');
cr_ok(str_contains($analystReply, 'یافته') || str_contains($analystReply, 'قطعی'), 'analyst chat surfaces findings path');
cr_ok(! preg_match('/پیش‌بینی[:\s]*[\d۰-۹]{5,}/u', $analystReply), 'analyst chat does not invent forecast numbers');
if (! empty($analystChat['job_id'])) {
    $createdJobs[] = (int) $analystChat['job_id'];
}
if (! empty($analystChat['conversation_id'])) {
    $createdConversations[] = (int) $analystChat['conversation_id'];
}

[$opAgainStatus] = $http($admin, 'POST', '/aibridge/assistant/copilot-role', $scope + ['role' => 'operator']);
cr_ok($opAgainStatus === 200, 'reselect operator');
[$mutateStatus, $mutate] = $http($admin, 'POST', '/aibridge/chat', $scope + [
    'message' => 'ثبت سند را اجرا کن '.$tag,
]);
cr_ok($mutateStatus === 200, 'operator mutation chat HTTP '.$mutateStatus);
cr_ok(($mutate['proposal_required'] ?? false) === true, 'operator mutation stays proposal_required');
cr_ok(($mutate['proposal_created'] ?? true) === false, 'bare execute chat does not create proposal');
cr_ok(($mutate['mutation'] ?? true) === false, 'operator mutation flag false');
cr_ok(($mutate['execute_from_chat'] ?? true) === false, 'operator execute_from_chat false');
cr_ok(($mutate['llm_round'] ?? true) === false, 'operator mutation llm_round false');
cr_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_sales_docs WHERE company_id=$cid")->fetchColumn() === $salesCountBefore, 'operator chat did not write sales');
cr_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid")->fetchColumn() === $voucherCountBefore, 'operator chat did not write vouchers');

$oneLineSales = 'برای مشتری «C-100» پیش‌نویس فاکتور فروش بساز: 1 عدد SKU-1 با قیمت واحد 10000 ریال';
fwrite(STDERR, "operator draft chat\n");
[$draftStatus, $draft] = $http($admin, 'POST', '/aibridge/chat', $scope + ['message' => $oneLineSales]);
cr_ok($draftStatus === 200, 'operator draft chat HTTP '.$draftStatus.' '.json_encode($draft, JSON_UNESCAPED_UNICODE));
cr_ok(($draft['proposal_created'] ?? false) === true, 'operator chat still creates a proposal');
$proposalId = (int) ($draft['proposal_id'] ?? 0);
cr_ok($proposalId > 0, 'operator proposal_id returned');
$createdProposals[] = $proposalId;
if (! empty($draft['job_id'])) {
    $createdJobs[] = (int) $draft['job_id'];
}
if (! empty($draft['conversation_id'])) {
    $createdConversations[] = (int) $draft['conversation_id'];
}
cr_ok(($draft['execute_from_chat'] ?? true) === false, 'draft chat execute_from_chat false');
cr_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_sales_docs WHERE company_id=$cid")->fetchColumn() === $salesCountBefore, 'proposal did not insert sales docs');
$proposalStatus = (string) (pdo()->query('SELECT status FROM ai_action_proposals WHERE id='.$proposalId)->fetchColumn() ?: '');
cr_ok($proposalStatus === 'proposed', 'proposal status stays proposed');

[$resetStatus, $reset] = $http($admin, 'POST', '/aibridge/assistant/copilot-role', $scope + ['role' => 'assistant']);
cr_ok($resetStatus === 200 && ($reset['role'] ?? '') === 'assistant', 'reset default assistant');

$noAi = User::query()->create([
    'name' => $tag.' noai',
    'email' => strtolower($tag).'.noai@example.test',
    'password' => bcrypt('CopilotRole!234'),
    'timezone' => 'Asia/Tehran',
    'date_format' => 'Y-m-d',
    'time_format' => 'H:i',
    'locale' => 'fa_IR',
    'super_admin' => false,
    'access_api' => true,
]);
$createdErp[] = (int) $noAi->id;
[$denyList] = $http($noAi, 'GET', '/aibridge/assistant/copilot-roles', $scope);
[$denySelect] = $http($noAi, 'POST', '/aibridge/assistant/copilot-role', $scope + ['role' => 'operator']);
cr_ok($denyList === 403, 'list without ai.use returned '.$denyList);
cr_ok($denySelect === 403, 'select without ai.use returned '.$denySelect);

$unmapped = User::query()->create([
    'name' => $tag.' unmapped',
    'email' => strtolower($tag).'.unmapped@example.test',
    'password' => bcrypt('CopilotRole!234'),
    'timezone' => 'Asia/Tehran',
    'date_format' => 'Y-m-d',
    'time_format' => 'H:i',
    'locale' => 'fa_IR',
    'super_admin' => false,
    'access_api' => true,
]);
$createdErp[] = (int) $unmapped->id;
$unmapped->givePermissionTo('ai.use');
[$unmapStatus, $unmapBody] = $http($unmapped, 'GET', '/aibridge/assistant/copilot-roles', $scope);
cr_ok($unmapStatus === 403, 'unmapped list returned '.$unmapStatus);
cr_ok(! str_contains(json_encode($unmapBody, JSON_UNESCAPED_UNICODE) ?: '', 'C-100'), 'unmapped list did not leak C-100');

$otherCompany = (int) $gateway->scoped($actor, static function () use ($actor): array {
    $id = (int) pdo()->query(
        'SELECT id FROM companies WHERE workspace_id='.(int) $actor['workspace_id'].' AND id<>'.(int) $actor['company_id'].' AND active=1 ORDER BY id LIMIT 1'
    )->fetchColumn();

    return ['id' => $id];
})['id'];
cr_ok($otherCompany > 0, 'second company exists for leak test');
[$wrongStatus, $wrongBody] = $http($admin, 'GET', '/aibridge/assistant/copilot-roles', [
    'workspace_id' => $actor['workspace_id'],
    'company_id' => $otherCompany,
]);
cr_ok(in_array($wrongStatus, [403, 422], true), 'wrong company fail-closed HTTP '.$wrongStatus);
cr_ok(! str_contains(json_encode($wrongBody, JSON_UNESCAPED_UNICODE) ?: '', 'C-100'), 'wrong company did not leak C-100');

[$missingStatus] = $http($admin, 'GET', '/aibridge/assistant/copilot-roles', []);
cr_ok(in_array($missingStatus, [403, 422], true), 'missing company fail-closed HTTP '.$missingStatus);

cr_ok(Permission::query()->where('name', 'ai.use')->exists(), 'Spatie ai.use missing');
$aiOnly = User::query()->create([
    'name' => $tag.' aionly',
    'email' => strtolower($tag).'.aionly@example.test',
    'password' => bcrypt('CopilotRole!234'),
    'timezone' => 'Asia/Tehran',
    'date_format' => 'Y-m-d',
    'time_format' => 'H:i',
    'locale' => 'fa_IR',
    'super_admin' => false,
    'access_api' => true,
]);
$createdErp[] = (int) $aiOnly->id;
$aiOnly->givePermissionTo('ai.use');
pdo()->prepare('INSERT INTO workspace_roles (workspace_id, name, role_key) VALUES (?,?,?)')
    ->execute([$wid, $tag.' ai', strtolower($tag).'_ai']);
$roleId = (int) pdo()->lastInsertId();
$createdRoles[] = $roleId;
$grant = pdo()->prepare(
    'INSERT INTO workspace_role_permissions (role_id, permission_id)
     SELECT ?, id FROM workspace_permissions WHERE permission_key=?'
);
$grant->execute([$roleId, 'ai.use']);
pdo()->prepare("INSERT INTO users (name,email,status,is_platform_admin,role,created_at,updated_at) VALUES (?,?, 'active',0,'viewer',NOW(),NOW())")
    ->execute([$tag.' ai', strtolower($tag).'.ai@example.test']);
$excelId = (int) pdo()->lastInsertId();
$createdExcel[] = $excelId;
pdo()->prepare("INSERT INTO workspace_members (workspace_id,user_id,role_id,status) VALUES (?,?,?,'active')")
    ->execute([$wid, $excelId, $roleId]);
$createdMembers[] = (int) pdo()->lastInsertId();
pdo()->prepare(
    "INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at)
     VALUES (?,?,?,?,'active',NOW(),NOW())"
)->execute([(int) $aiOnly->id, $excelId, $wid, $cid]);
$createdBindings[] = (int) pdo()->lastInsertId();

$limitedBefore = $aiOnly->getPermissionNames()->all();
sort($limitedBefore);
fwrite(STDERR, "limited operator select\n");
[$limitedSelectStatus, $limitedSelect] = $http($aiOnly, 'POST', '/aibridge/assistant/copilot-role', $scope + ['role' => 'operator']);
cr_ok($limitedSelectStatus === 200 && ($limitedSelect['role'] ?? '') === 'operator', 'limited user can select operator experience');
$aiOnly->refresh();
$limitedAfter = $aiOnly->getPermissionNames()->all();
sort($limitedAfter);
cr_ok($limitedAfter === $limitedBefore, 'limited operator select did not add Spatie permissions');
cr_ok(! in_array('accounting.reports.view', $limitedAfter, true), 'operator select did not grant accounting.reports.view');
[$tbStatus, $tbBody] = $http($aiOnly, 'GET', '/aibridge/operations/trial-balance', $scope);
cr_ok($tbStatus === 403, 'operator role did not grant trial-balance read '.$tbStatus);
cr_ok(! str_contains(json_encode($tbBody, JSON_UNESCAPED_UNICODE) ?: '', 'C-100'), 'denied trial-balance did not leak C-100');
[$searchStatus] = $http($aiOnly, 'GET', '/aibridge/operations/search', $scope + [
    'kind' => 'parties',
    'query' => 'C-100',
]);
cr_ok($searchStatus === 403, 'operator role did not grant party search '.$searchStatus);

$assistantRoutes = (string) file_get_contents($root.'/erpsmart/modules/Assistant/resources/js/routes.js');
$home = (string) file_get_contents($root.'/erpsmart/modules/Assistant/resources/js/views/AssistantHome.vue');
$apiRoutes = (string) file_get_contents($root.'/erpsmart/modules/AiBridge/routes/api.php');
$coreMenu = (string) file_get_contents($root.'/erpsmart/modules/Core/app/Providers/CoreServiceProvider.php');
cr_ok(! str_contains($assistantRoutes, 'intelligent-home'), 'assistant routes do not introduce intelligent-home');
cr_ok(! str_contains($apiRoutes, 'intelligent-home'), 'aibridge api does not introduce intelligent-home');
cr_ok(! str_contains($home, 'Intelligent Home') && ! str_contains($home, 'خانه هوشمند ساخته شد'), 'Vue does not claim Intelligent Home built');
cr_ok(str_contains($home, 'نقش‌های copilot'), 'Assistant home shows copilot roles');
cr_ok(str_contains($home, 'نقش فقط تجربه گفتگو را عوض می‌کند و مجوز اضافه نمی‌دهد.'), 'Vue copy says role does not grant permission');
cr_ok(str_contains($home, 'خانه هوشمند ساخته نشده است.'), 'Vue copy says Intelligent Home is not built');
cr_ok(str_contains($home, 'clearCopilotRoles()'), 'Vue clears roles when company is empty');
cr_ok(str_contains($coreMenu, "'/dashboard'"), 'dashboard home remains');
$web = (string) (@file_get_contents($root.'/erpsmart/modules/Assistant/routes/web.php') ?: '');
cr_ok(! str_contains($web, 'intelligent-home'), 'no intelligent-home web route');
cr_ok(! is_file($root.'/erpsmart/modules/Assistant/resources/js/views/IntelligentHome.vue'), 'Intelligent Home Vue page absent');
cr_ok(! str_contains($assistantRoutes, "/dashboard"), 'assistant routes do not replace dashboard');

$mapping88After = pdo()->query('SELECT id, erpsmart_user_id, excel_user_id, workspace_id, company_id, status FROM shell_actor_bindings WHERE id=88')->fetch() ?: [];
cr_ok((int) ($mapping88After['id'] ?? 0) === 88, 'mapped admin binding 88 preserved');
cr_ok(($mapping88After['status'] ?? '') === ($mapping88['status'] ?? ''), 'binding 88 status unchanged');
cr_ok((int) ($mapping88After['excel_user_id'] ?? 0) === (int) ($mapping88['excel_user_id'] ?? -1), 'binding 88 excel user unchanged');

foreach ($fixtureSql as $code => $sql) {
    cr_ok((int) pdo()->query($sql)->fetchColumn() >= 1, $code.' fixture missing after test');
}
cr_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_sales_docs WHERE company_id=$cid")->fetchColumn() === $salesCountBefore, 'sales docs unchanged after cleanup prep');
cr_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid")->fetchColumn() === $voucherCountBefore, 'vouchers unchanged');
if ($stockCountBefore >= 0) {
    cr_ok((int) pdo()->query('SELECT COUNT(*) FROM acc_inventory_docs WHERE company_id='.$cid)->fetchColumn() === $stockCountBefore, 'inventory docs unchanged');
}

$cleanup();
$leftoverJobs = (int) pdo()->query("SELECT COUNT(*) FROM ai_jobs WHERE prompt LIKE '%".$tag."%'")->fetchColumn();
$leftoverUsers = (int) User::query()->where('email', 'like', strtolower($tag).'%')->count();
cr_ok($leftoverJobs === 0, 'test jobs cleaned');
cr_ok($leftoverUsers === 0, 'test users cleaned');
cr_ok((int) pdo()->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn() >= 1, 'C-100 still present after cleanup');
cr_ok((int) pdo()->query('SELECT COUNT(*) FROM ai_action_proposals')->fetchColumn() === $proposalCountBefore, 'proposal count restored after cleanup');

echo "ROLES LISTED DEFAULT ASSISTANT: PASS\n";
echo "ROLE DOES NOT GRANT PERMISSION: PASS\n";
echo "SUPERVISOR ACTIVATION REJECTED: PASS\n";
echo "OPERATOR STILL PROPOSAL-REQUIRED: PASS\n";
echo "INTELLIGENT HOME NOT INTRODUCED: PASS\n";
echo "LLM_ROUND FALSE: PASS\n";
echo "PERMISSIONS FAIL CLOSED: PASS\n";
echo "SEEDS INTACT: PASS\n";
echo "CLEANUP: PASS\n";
echo "SHELL COPILOT ROLE TEST: PASS\n";
exit(0);
