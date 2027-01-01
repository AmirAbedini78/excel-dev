<?php
/**
 * R09 / ED-AI-005 + ED-AI-006 — shell tool catalog cut and permission-filtered skills.
 * Write tools stay off the read allowlist. Without ai.use, catalog/capabilities return 403.
 *
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_aibridge_catalog_test.php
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

function cat_fail(string $msg): void
{
    global $cleanup;
    if (is_callable($cleanup)) {
        $cleanup();
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function cat_ok(bool $cond, string $msg): void
{
    if (! $cond) {
        cat_fail($msg);
    }
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
cat_ok($gateway->available(), 'root kernel mounted');
$gateway->kernel();
cat_ok((string) pdo()->query('SELECT DATABASE()')->fetchColumn() === 'exceldev_sor', 'catalog test requires exceldev_sor');

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
cat_ok($admin !== null, 'super admin missing');

$get = function (User $user, string $uri, array $query = []) use ($app, $kernel): array {
    $app['auth']->forgetGuards();
    $app['auth']->guard('web')->setUser($user);
    $app['auth']->guard('sanctum')->setUser($user);
    $request = Request::create('/api'.$uri, 'GET', $query, [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]);
    $response = $kernel->handle($request);

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: [], (string) $response->getContent()];
};

$binding = collect($gateway->bindings((int) $admin->id))->firstWhere('usable', true);
cat_ok((bool) $binding, 'admin mapping missing');
$scope = [
    'workspace_id' => (int) $binding['workspace_id'],
    'company_id' => (int) $binding['company_id'],
];
$actor = [
    'erpsmart_user_id' => (int) $admin->id,
    'workspace_id' => $scope['workspace_id'],
    'company_id' => $scope['company_id'],
];

$fixtures = [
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
foreach ($fixtures as $code => $sql) {
    cat_ok((int) pdo()->query($sql)->fetchColumn() >= 1, $code.' fixture missing before test');
}

$proposalBefore = pdo()->query('SELECT id, status, tool_name, row_version FROM ai_action_proposals WHERE id=1 LIMIT 1')->fetch() ?: [];
cat_ok((int) ($proposalBefore['id'] ?? 0) === 1, 'proposal id 1 missing');

$allowed = AiBridgeFacade::ALLOWED_READ_TOOLS;
$configAllowed = config('aibridge.allowed_read_tools', []);
cat_ok($allowed === $configAllowed, 'shell config allowlist matches facade');
$excluded = AiBridgeFacade::excludedReadTools();
$writes = AiBridgeFacade::writeTools();
cat_ok(count($allowed) === 16, 'allowlist stays the declared 16-tool cut');
cat_ok(count($excluded) === 28, '28 remaining registry reads stay excluded');
foreach ($writes as $writeTool) {
    cat_ok(! in_array($writeTool, $allowed, true), $writeTool.' is not on the read allowlist');
    cat_ok(! in_array($writeTool, $configAllowed, true), $writeTool.' is not on shell config allowlist');
}
foreach (['create_voucher_draft', 'create_warehouse_receipt', 'propose_master_data_operation'] as $writeTool) {
    cat_ok(! in_array($writeTool, $allowed, true), $writeTool.' remains forbidden on read allowlist');
}

$deniedWrite = $gateway->scoped($actor, static function (): array {
    try {
        InProcessKernel::readTool('create_voucher_draft', ['lines' => []]);

        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
});
cat_ok(($deniedWrite['ok'] ?? true) === false, 'create_voucher_draft must not execute as a read');
cat_ok(($deniedWrite['error'] ?? '') === 'tool_not_allowlisted', 'write tool read is tool_not_allowlisted');

$adminCatalog = $gateway->skillCatalog($actor);
$adminSkills = $adminCatalog['skills'] ?? [];
$adminIds = array_map(static fn (array $row): string => (string) ($row['id'] ?? ''), $adminSkills);
cat_ok(($adminCatalog['ok'] ?? false) === true, 'admin skill catalog ok');
cat_ok(in_array('assistant-help', $adminIds, true), 'admin sees assistant-help');
cat_ok(in_array('customer-review', $adminIds, true), 'admin with crm.view sees customer-review');
cat_ok(! in_array('create-sales-invoice', $adminIds, true), 'admin without sales.edit does not see create-sales-invoice');
foreach ($adminSkills as $skill) {
    cat_ok(($skill['grants_permission'] ?? true) === false, 'skill '.$skill['id'].' does not grant permission');
    cat_ok(($skill['executable'] ?? true) === false, 'skill '.$skill['id'].' is not executable from catalog');
}

[$status, $body] = $get($admin, '/aibridge/catalog', $scope);
cat_ok($status === 200 && ! empty($body['ok']), 'admin catalog HTTP '.$status);
cat_ok(($body['read_cut']['declared'] ?? false) === true, 'HTTP catalog declares cut');
cat_ok(($body['read_cut']['excluded_read_tools'] ?? []) === $excluded, 'HTTP catalog names excluded reads');
cat_ok(preg_match('/\p{Arabic}/u', (string) ($body['read_cut']['note'] ?? '')) === 1, 'HTTP cut note is Persian');
$httpSkillIds = array_map(static fn (array $row): string => (string) ($row['id'] ?? ''), $body['skills'] ?? []);
cat_ok(in_array('assistant-help', $httpSkillIds, true), 'HTTP catalog shows assistant-help');
foreach (($body['tools'] ?? []) as $tool) {
    $name = (string) ($tool['name'] ?? '');
    cat_ok(in_array($name, $allowed, true), 'HTTP catalog tool '.$name.' is allowlisted');
    cat_ok(! in_array($name, $writes, true), 'HTTP catalog tool '.$name.' is not a write tool');
}

[$opsStatus, $ops] = $get($admin, '/aibridge/operations', $scope);
cat_ok($opsStatus === 200 && ! empty($ops['ok']), 'admin operations HTTP '.$opsStatus);
$opsSkillIds = array_map(static fn (array $row): string => (string) ($row['id'] ?? ''), $ops['skills'] ?? []);
cat_ok(in_array('assistant-help', $opsSkillIds, true), 'capabilities payload shows assistant-help');
cat_ok(($ops['read_cut']['declared'] ?? false) === true, 'capabilities payload declares cut');
cat_ok(($ops['capabilities']['skills'][0]['id'] ?? '') !== '', 'copilot_capabilities still returns skills');

[$connStatus, $conn] = $get($admin, '/aibridge/connection');
cat_ok($connStatus === 200 && ! empty($conn['ok']), 'admin connection HTTP '.$connStatus);
cat_ok(($conn['read_cut']['declared'] ?? false) === true, 'connection catalog declares cut');

$tag = 'R09CAT'.strtoupper(bin2hex(random_bytes(3)));
$createdErp = [];
$createdExcel = [];
$createdRoles = [];
$createdMembers = [];
$createdBindings = [];
$cleanup = static function () use (&$createdErp, &$createdExcel, &$createdRoles, &$createdMembers, &$createdBindings): void {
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
        pdo()->prepare('DELETE FROM users WHERE id=?')->execute([(int) $id]);
    }
    foreach ($createdErp as $id) {
        User::query()->whereKey((int) $id)->delete();
    }
};
$GLOBALS['catalog_cleanup'] = $cleanup;
register_shutdown_function(static function () use ($cleanup): void {
    $cleanup();
});

$makeErp = static function (string $suffix) use (&$createdErp, $tag): User {
    $user = User::query()->create([
        'name' => $tag.' '.$suffix,
        'email' => strtolower($tag).'.'.$suffix.'@example.test',
        'password' => bcrypt('CatalogTest!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => false,
        'access_api' => true,
    ]);
    $createdErp[] = (int) $user->id;

    return $user;
};

$noAi = $makeErp('noai');
[$denyCatalog] = $get($noAi, '/aibridge/catalog', $scope);
[$denyOps] = $get($noAi, '/aibridge/operations', $scope);
[$denyConn] = $get($noAi, '/aibridge/connection');
[$denyStatus] = $get($noAi, '/aibridge/status');
cat_ok($denyCatalog === 403, 'catalog without ai.use returned '.$denyCatalog);
cat_ok($denyOps === 403, 'operations without ai.use returned '.$denyOps);
cat_ok($denyConn === 403, 'connection without ai.use returned '.$denyConn);
cat_ok($denyStatus === 403, 'status without ai.use returned '.$denyStatus);

cat_ok(Permission::query()->where('name', 'ai.use')->exists(), 'Spatie ai.use missing');
$aiOnly = $makeErp('aionly');
$aiOnly->givePermissionTo('ai.use');

$wid = $scope['workspace_id'];
$cid = $scope['company_id'];
pdo()->prepare('INSERT INTO workspace_roles (workspace_id, name, role_key) VALUES (?,?,?)')
    ->execute([$wid, $tag.' ai', strtolower($tag).'_ai']);
$roleId = (int) pdo()->lastInsertId();
$createdRoles[] = $roleId;
$grant = pdo()->prepare(
    'INSERT INTO workspace_role_permissions (role_id, permission_id)
     SELECT ?, id FROM workspace_permissions WHERE permission_key=?'
);
$grant->execute([$roleId, 'ai.use']);
cat_ok((int) pdo()->query('SELECT COUNT(*) FROM workspace_role_permissions WHERE role_id='.(int) $roleId)->fetchColumn() === 1, 'ai.use grant incomplete');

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

[$aiStatus, $aiBody] = $get($aiOnly, '/aibridge/catalog', $scope);
cat_ok($aiStatus === 200 && ! empty($aiBody['ok']), 'ai.use-only catalog HTTP '.$aiStatus.' '.json_encode($aiBody, JSON_UNESCAPED_UNICODE));
$aiIds = array_map(static fn (array $row): string => (string) ($row['id'] ?? ''), $aiBody['skills'] ?? []);
cat_ok(in_array('assistant-help', $aiIds, true), 'ai.use-only sees assistant-help');
cat_ok(in_array('executive-brief', $aiIds, true), 'ai.use-only sees executive-brief');
cat_ok(! in_array('customer-review', $aiIds, true), 'ai.use-only does not see crm.view skill');
cat_ok(! in_array('sales-margin', $aiIds, true), 'ai.use-only does not see sales.view skill');
cat_ok(! in_array('inventory-risk', $aiIds, true), 'ai.use-only does not see inventory.view skill');
cat_ok(! in_array('create-sales-invoice', $aiIds, true), 'ai.use-only does not see sales.edit proposal skill');

[$aiOpsStatus, $aiOps] = $get($aiOnly, '/aibridge/operations', $scope);
cat_ok($aiOpsStatus === 200, 'ai.use-only operations HTTP '.$aiOpsStatus);
$aiOpsIds = array_map(static fn (array $row): string => (string) ($row['id'] ?? ''), $aiOps['skills'] ?? []);
cat_ok(! in_array('customer-review', $aiOpsIds, true), 'capabilities hides crm skill without crm.view');

$noAiUseScope = $gateway->scoped($actor, static function () use ($actor): array {
    $narrow = InProcessKernel::boundScope();
    $narrow['permissions'] = ['accounting.view'];
    InProcessKernel::useScope($narrow);
    try {
        InProcessKernel::skillCatalog();

        return ['ok' => true, 'error' => ''];
    } catch (Throwable $e) {
        return ['ok' => false, 'error' => $e->getMessage()];
    }
});
cat_ok(($noAiUseScope['error'] ?? '') === 'permission_denied', 'kernel skill catalog without ai.use is permission_denied');

$proposalAfter = pdo()->query('SELECT id, status, tool_name, row_version FROM ai_action_proposals WHERE id=1 LIMIT 1')->fetch() ?: [];
cat_ok(($proposalAfter['status'] ?? '') === ($proposalBefore['status'] ?? ''), 'proposal id 1 status changed');
cat_ok((int) ($proposalAfter['row_version'] ?? 0) === (int) ($proposalBefore['row_version'] ?? -1), 'proposal id 1 row_version changed');
foreach ($fixtures as $code => $sql) {
    cat_ok((int) pdo()->query($sql)->fetchColumn() >= 1, $code.' fixture missing after test');
}

$cleanup();
$GLOBALS['catalog_cleanup'] = null;

echo "NO LIVE MODEL ROUND\n";
echo "DECLARED READ CUT\n";
echo "WRITE TOOLS OFF READ ALLOWLIST\n";
echo "CATALOG 403 WITHOUT AI.USE\n";
echo "SKILLS FILTERED BY PERMISSION\n";
echo "SHELL AIBRIDGE CATALOG TEST: PASS\n";
exit(0);
