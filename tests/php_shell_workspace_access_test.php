<?php
/**
 * R05 / ED-TEN-003 — shell workspace member access.
 * Writes only root access tables. No ErpSmart user merge, no shell_actor_bindings writes.
 * Unmapped admin fails closed. Live fixtures stay intact.
 *
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_workspace_access_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Modules\AiBridge\Support\SorForms;
use Modules\Users\Models\User;

$cleanup = static function (): void {
};

function acc_fail(string $msg): void
{
    global $cleanup;
    if (is_callable($cleanup)) {
        $cleanup();
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function acc_check(bool $ok, string $msg): void
{
    if (! $ok) {
        acc_fail($msg);
    }
}

acc_check(SorForms::boot(), 'root kernel unavailable');
$db = pdo();
if ((string) $db->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    acc_fail('workspace access test requires the exceldev_sor database');
}

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
acc_check($admin !== null, 'super admin missing');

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

$liveAdminBinding = $db->query(
    'SELECT id, erpsmart_user_id, excel_user_id, workspace_id, company_id, status FROM shell_actor_bindings WHERE id=88'
)->fetch();
acc_check(is_array($liveAdminBinding) && (int) $liveAdminBinding['id'] === 88, 'live admin mapping id 88 missing');
acc_check((string) $liveAdminBinding['status'] === 'active', 'live admin mapping id 88 is not active');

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
    acc_check((int) $db->query($sql)->fetchColumn() >= 1, $code.' fixture missing before test');
}

$excelUsersBefore = $db->query('SELECT id, name, email, status, role FROM users ORDER BY id')->fetchAll();
$erpUsersBefore = User::query()->orderBy('id')->get(['id', 'name', 'email', 'super_admin'])->toArray();
$bindingsBefore = $db->query('SELECT id, erpsmart_user_id, excel_user_id, workspace_id, company_id, status FROM shell_actor_bindings ORDER BY id')->fetchAll();
$mainId = (int) $db->query("SELECT id FROM workspaces WHERE slug='workspace-main' LIMIT 1")->fetchColumn();
acc_check($mainId === 1, 'workspace-main is not id 1');

$tag = 'R05ACC'.strtoupper(bin2hex(random_bytes(3)));
$ids = [
    'workspace' => 0,
    'company' => 0,
    'owner' => 0,
    'member' => 0,
    'invited' => 0,
    'binding' => 0,
];
$createdErp = [];

$makeErp = static function (string $suffix, bool $super) use (&$createdErp, $tag): User {
    $user = User::query()->create([
        'name' => $tag.' '.$suffix,
        'email' => strtolower($tag).'.'.$suffix.'@example.test',
        'password' => bcrypt('AccessTest!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => $super,
        'access_api' => true,
    ]);
    $createdErp[] = (int) $user->id;

    return $user;
};

$cleanup = static function () use ($db, &$ids, &$createdErp, $admin, $liveAdminBinding, $tag): void {
    if ($ids['binding'] > 0) {
        $db->prepare('DELETE FROM shell_actor_bindings WHERE id=?')->execute([(int) $ids['binding']]);
    }
    foreach ($createdErp as $uid) {
        $db->prepare('DELETE FROM shell_actor_bindings WHERE erpsmart_user_id=?')->execute([(int) $uid]);
        User::query()->whereKey($uid)->delete();
    }
    if ($ids['workspace'] > 0) {
        $wid = (int) $ids['workspace'];
        $roleIds = $db->query('SELECT id FROM workspace_roles WHERE workspace_id='.$wid)->fetchAll(PDO::FETCH_COLUMN);
        foreach ($roleIds as $rid) {
            $db->prepare('DELETE FROM workspace_role_permissions WHERE role_id=?')->execute([(int) $rid]);
        }
        $db->prepare('DELETE FROM workspace_members WHERE workspace_id=?')->execute([$wid]);
        $db->prepare('DELETE FROM workspace_roles WHERE workspace_id=?')->execute([$wid]);
        $db->prepare('DELETE FROM companies WHERE workspace_id=?')->execute([$wid]);
        $db->prepare('DELETE FROM audit_logs WHERE workspace_id=?')->execute([$wid]);
        $db->prepare('DELETE FROM workspaces WHERE id=? AND slug<>?')->execute([$wid, 'workspace-main']);
    }
    foreach (['owner', 'member', 'invited'] as $key) {
        if ($ids[$key] > 0) {
            $db->prepare('DELETE FROM workspace_members WHERE user_id=?')->execute([(int) $ids[$key]]);
            $db->prepare('DELETE FROM users WHERE id=? AND email LIKE ?')->execute([(int) $ids[$key], strtolower($tag).'%@example.test']);
        }
    }
    $db->prepare('DELETE FROM users WHERE email LIKE ?')->execute([strtolower($tag).'%@example.test']);
    $db->prepare(
        'UPDATE shell_actor_bindings SET excel_user_id=?, workspace_id=?, company_id=?, status=?, updated_at=NOW() WHERE id=88'
    )->execute([
        (int) $liveAdminBinding['excel_user_id'],
        (int) $liveAdminBinding['workspace_id'],
        (int) $liveAdminBinding['company_id'],
        (string) $liveAdminBinding['status'],
    ]);
    $db->exec('DELETE FROM shell_actor_bindings WHERE erpsmart_user_id='.(int) $admin->id.' AND id<>88');
};

try {
    $db->prepare(
        "INSERT INTO users (name,email,password_hash,role,status,is_platform_admin,created_at,updated_at)
         VALUES (?,?,?,'accountant','active',0,NOW(),NOW())"
    )->execute([$tag.' owner', strtolower($tag).'.owner@example.test', password_hash('AccessTest!234', PASSWORD_DEFAULT)]);
    $ids['owner'] = (int) $db->lastInsertId();
    $db->prepare(
        "INSERT INTO users (name,email,password_hash,role,status,is_platform_admin,created_at,updated_at)
         VALUES (?,?,?,'accountant','active',0,NOW(),NOW())"
    )->execute([$tag.' member', strtolower($tag).'.member@example.test', password_hash('AccessTest!234', PASSWORD_DEFAULT)]);
    $ids['member'] = (int) $db->lastInsertId();

    $db->prepare(
        "INSERT INTO workspaces (name,slug,owner_user_id,status,plan_key,subscription_status,created_at,updated_at)
         VALUES (?,?,?,'active','starter','trial',NOW(),NOW())"
    )->execute([$tag.' workspace', strtolower($tag).'-ws', $ids['owner']]);
    $ids['workspace'] = (int) $db->lastInsertId();
    acc_check($ids['workspace'] > 1, 'disposable workspace was not created');
    Tenant::seedDefaultRoles($db, $ids['workspace']);
    $ownerRole = (int) $db->query("SELECT id FROM workspace_roles WHERE workspace_id=".(int) $ids['workspace']." AND role_key='owner'")->fetchColumn();
    $accountantRole = (int) $db->query("SELECT id FROM workspace_roles WHERE workspace_id=".(int) $ids['workspace']." AND role_key='accountant'")->fetchColumn();
    $managerRole = (int) $db->query("SELECT id FROM workspace_roles WHERE workspace_id=".(int) $ids['workspace']." AND role_key='manager'")->fetchColumn();
    acc_check($ownerRole > 0 && $accountantRole > 0 && $managerRole > 0, 'default roles missing on disposable workspace');
    $db->prepare("INSERT INTO workspace_members (workspace_id,user_id,role_id,status,joined_at,created_at,updated_at) VALUES (?,?,?,'active',NOW(),NOW(),NOW())")
        ->execute([$ids['workspace'], $ids['owner'], $ownerRole]);
    $db->prepare("INSERT INTO workspace_members (workspace_id,user_id,role_id,status,joined_at,created_at,updated_at) VALUES (?,?,?,'active',NOW(),NOW(),NOW())")
        ->execute([$ids['workspace'], $ids['member'], $accountantRole]);
    $memberRowId = (int) $db->query('SELECT id FROM workspace_members WHERE workspace_id='.(int) $ids['workspace'].' AND user_id='.(int) $ids['member'])->fetchColumn();
    $ownerMemberId = (int) $db->query('SELECT id FROM workspace_members WHERE workspace_id='.(int) $ids['workspace'].' AND user_id='.(int) $ids['owner'])->fetchColumn();

    $db->prepare("INSERT INTO companies (name, workspace_id, active, company_type, created_at, updated_at) VALUES (?,?,1,'بازرگانی',NOW(),NOW())")
        ->execute([$tag.' company', $ids['workspace']]);
    $ids['company'] = (int) $db->lastInsertId();

    $mappedAdmin = $makeErp('mapped', true);
    $nonAdmin = $makeErp('clerk', false);
    $unmapped = $makeErp('unmapped', true);
    $erpUsersAfterFixture = User::query()->orderBy('id')->get(['id', 'name', 'email', 'super_admin'])->toArray();
    $bindingsAfterFixture = $db->query('SELECT id, erpsmart_user_id, excel_user_id, workspace_id, company_id, status FROM shell_actor_bindings ORDER BY id')->fetchAll();

    $db->prepare(
        "INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at)
         VALUES (?,?,?,?,'active',NOW(),NOW())"
    )->execute([(int) $mappedAdmin->id, $ids['owner'], $ids['workspace'], $ids['company']]);
    $ids['binding'] = (int) $db->lastInsertId();
    $bindingsAfterMap = $db->query('SELECT id, erpsmart_user_id, excel_user_id, workspace_id, company_id, status FROM shell_actor_bindings ORDER BY id')->fetchAll();

    $scope = ['workspace_id' => $ids['workspace'], 'company_id' => $ids['company']];

    [$status] = $get($nonAdmin, '/aibridge/workspace-access', $scope);
    acc_check($status === 403, "non-admin list returned $status");
    [$status] = $api($nonAdmin, 'POST', '/aibridge/workspace-access/members/'.$memberRowId, $scope + ['role_id' => $managerRole]);
    acc_check($status === 403, "non-admin role change returned $status");

    [$status, $listed] = $get($mappedAdmin, '/aibridge/workspace-access', $scope);
    acc_check($status === 200 && ! empty($listed['ok']), 'mapped admin list failed: '.json_encode($listed, JSON_UNESCAPED_UNICODE));
    acc_check(($listed['workspace']['id'] ?? 0) === $ids['workspace'], 'list used the wrong workspace');
    acc_check(empty($listed['workspace']['is_main']), 'disposable workspace was treated as main');
    $emails = array_column($listed['members'] ?? [], 'email');
    acc_check(in_array(strtolower($tag).'.owner@example.test', $emails, true), 'owner missing from member list');
    acc_check(in_array(strtolower($tag).'.member@example.test', $emails, true), 'member missing from member list');
    acc_check(isset($listed['members'][0]['name'], $listed['members'][0]['email'], $listed['members'][0]['role_name'], $listed['members'][0]['status']), 'member list missing required fields');
    foreach ($listed['members'] ?? [] as $memberRow) {
        $joinedAt = (string) ($memberRow['joined_at'] ?? '');
        $jalali = (string) ($memberRow['joined_at_jalali'] ?? '');
        acc_check($joinedAt !== '', 'member joined_at missing');
        acc_check(preg_match('/^\d{4}-\d{2}-\d{2}/', $joinedAt) === 1, 'joined_at is not Gregorian storage');
        acc_check($jalali !== '', 'member joined_at_jalali missing');
        acc_check(preg_match('/^\d{4}\/\d{2}\/\d{2}$/', $jalali) === 1, 'joined_at_jalali is not Y/m/d');
        $dateOnly = substr($joinedAt, 0, 10);
        $expected = IranLocalizationDate::gregorianDateToJalali($dateOnly);
        acc_check($expected !== null && $jalali === $expected, 'joined_at_jalali does not match joined_at');
    }

    [$status, $changed] = $api($mappedAdmin, 'POST', '/aibridge/workspace-access/members/'.$memberRowId, $scope + ['role_id' => $managerRole]);
    acc_check($status === 200 && ! empty($changed['ok']), 'role change failed: '.json_encode($changed, JSON_UNESCAPED_UNICODE));
    acc_check(($changed['wrote_tables'] ?? []) === ['workspace_members'], 'role change wrote tables other than workspace_members');
    acc_check((int) $db->query('SELECT role_id FROM workspace_members WHERE id='.$memberRowId)->fetchColumn() === $managerRole, 'role change did not persist');

    [$status, $self] = $api($mappedAdmin, 'POST', '/aibridge/workspace-access/members/'.$ownerMemberId.'/remove', $scope);
    acc_check($status === 422, "self-remove returned $status");
    acc_check(($self['error'] ?? '') === 'access_self_remove_forbidden', 'self-remove was not rejected');
    acc_check(str_contains((string) ($self['message'] ?? ''), 'عضویت خودتان'), 'self-remove message is not Persian');
    acc_check((string) $db->query('SELECT status FROM workspace_members WHERE id='.$ownerMemberId)->fetchColumn() === 'active', 'self-remove changed owner membership');

    $inviteEmail = strtolower($tag).'.invite@example.test';
    $usersBeforeInvite = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    [$status, $invited] = $api($mappedAdmin, 'POST', '/aibridge/workspace-access/members', $scope + [
        'name' => $tag.' invite',
        'email' => $inviteEmail,
        'password' => 'AccessTest!234',
        'role_id' => $accountantRole,
    ]);
    acc_check($status === 200 && ! empty($invited['ok']), 'invite failed: '.json_encode($invited, JSON_UNESCAPED_UNICODE));
    acc_check(($invited['wrote_tables'] ?? []) === ['users', 'workspace_members'], 'invite wrote unexpected tables');
    $ids['invited'] = (int) $db->query('SELECT id FROM users WHERE email='.$db->quote($inviteEmail))->fetchColumn();
    acc_check($ids['invited'] > 0, 'invite did not create a root user');
    acc_check((int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn() === $usersBeforeInvite + 1, 'invite user count mismatch');

    [$status, $mainInvite] = $api($admin, 'POST', '/aibridge/workspace-access/members', [
        'workspace_id' => 1,
        'company_id' => 1,
        'name' => $tag.' main',
        'email' => strtolower($tag).'.main@example.test',
        'password' => 'AccessTest!234',
        'role_id' => (int) $db->query("SELECT id FROM workspace_roles WHERE workspace_id=1 AND role_key='viewer'")->fetchColumn(),
    ]);
    acc_check($status === 422, "main workspace invite returned $status");
    acc_check(($mainInvite['error'] ?? '') === 'access_main_invite_locked', 'main workspace invite was not rejected');
    acc_check((int) $db->query('SELECT COUNT(*) FROM users WHERE email='.$db->quote(strtolower($tag).'.main@example.test'))->fetchColumn() === 0, 'main invite created a root user');

    $erpUsersAfterWrites = User::query()->orderBy('id')->get(['id', 'name', 'email', 'super_admin'])->toArray();
    acc_check($erpUsersAfterWrites === $erpUsersAfterFixture, 'workspace access wrote ErpSmart users');
    $bindingsAfterWrites = $db->query('SELECT id, erpsmart_user_id, excel_user_id, workspace_id, company_id, status FROM shell_actor_bindings ORDER BY id')->fetchAll();
    acc_check($bindingsAfterWrites === $bindingsAfterMap, 'workspace access wrote shell_actor_bindings');

    [$status, $unmappedList] = $get($unmapped, '/aibridge/workspace-access');
    acc_check(in_array($status, [403, 422], true), "unmapped list returned $status");
    acc_check(empty($unmappedList['members']), 'unmapped admin received member rows');
    acc_check(($unmappedList['workspace']['id'] ?? 0) !== 1, 'unmapped admin was given the first workspace');

    [$status, $unmappedForced] = $get($unmapped, '/aibridge/workspace-access', ['workspace_id' => 1, 'company_id' => 1]);
    acc_check($status === 403, "unmapped forced scope returned $status");
    acc_check(($unmappedForced['error'] ?? '') === 'scope_unmapped', 'unmapped forced scope did not fail closed');

    [$status, $partiesEmpty] = $get($unmapped, '/parties');
    $encodedEmpty = json_encode($partiesEmpty, JSON_UNESCAPED_UNICODE);
    acc_check(! str_contains((string) $encodedEmpty, 'C-100'), 'unmapped user saw C-100');
    acc_check($status === 200 || $status === 403, "unmapped parties returned $status");

    [$status, $mappedParties] = $get($mappedAdmin, '/parties', $scope);
    $encodedMapped = json_encode($mappedParties, JSON_UNESCAPED_UNICODE);
    acc_check(! str_contains((string) $encodedMapped, 'C-100'), 'disposable mapped admin leaked C-100');

    $src = file_get_contents($root.'/app/Core/ShellWorkspaceAccess.php');
    acc_check(is_string($src) && ! preg_match('/INSERT INTO shell_actor_bindings|UPDATE shell_actor_bindings|DELETE FROM shell_actor_bindings/i', (string) $src), 'access domain writes shell_actor_bindings');
    acc_check(! preg_match('/tbl_users|Modules\\\\Users/i', (string) $src), 'access domain touches ErpSmart users');
    $ctrl = file_get_contents($root.'/erpsmart/modules/AiBridge/app/Http/Controllers/ShellWorkspaceAccessController.php');
    acc_check(is_string($ctrl) && ! str_contains($ctrl, 'ORDER BY id LIMIT 1'), 'access controller picks a first workspace');
    $js = file_get_contents($root.'/erpsmart/modules/AiBridge/resources/js/app.js');
    acc_check(is_string($js) && str_contains($js, "access: '/settings/workspace-access'"), 'excel access target still points at ErpSmart users');
    acc_check(str_contains((string) $js, '/settings/shell-mapping'), 'mapping page route missing');
} catch (Throwable $e) {
    $cleanup();
    acc_fail($e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
}

$cleanup();

$restored = $db->query('SELECT id, excel_user_id, workspace_id, company_id, status FROM shell_actor_bindings WHERE id=88')->fetch();
acc_check(is_array($restored) && (int) $restored['id'] === 88 && (string) $restored['status'] === 'active', 'live admin mapping id 88 was not restored');
acc_check((int) $db->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn() === 1, 'C-100 seed row missing after cleanup');
acc_check((int) $db->query("SELECT COUNT(*) FROM acc_parties WHERE code='S-200'")->fetchColumn() === 1, 'S-200 seed row missing after cleanup');
acc_check((int) $db->query("SELECT COUNT(*) FROM acc_items WHERE code='SKU-1'")->fetchColumn() === 1, 'SKU-1 seed row missing after cleanup');
acc_check((int) $db->query("SELECT COUNT(*) FROM acc_warehouses WHERE code='WH-1'")->fetchColumn() === 1, 'WH-1 seed row missing after cleanup');
acc_check((int) $db->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn() === 1, 'INV-1 seed row missing after cleanup');
acc_check((int) $db->query("SELECT COUNT(*) FROM acc_cash_accounts WHERE code='BNK-1'")->fetchColumn() === 1, 'BNK-1 seed row missing after cleanup');
acc_check((int) $db->query("SELECT COUNT(*) FROM acc_checks WHERE check_no='CHK-100'")->fetchColumn() === 1, 'CHK-100 seed row missing after cleanup');
acc_check((int) $db->query("SELECT COUNT(*) FROM acc_accounts WHERE code='1101'")->fetchColumn() >= 1, '1101 missing after cleanup');
acc_check((int) $db->query("SELECT COUNT(*) FROM acc_accounts WHERE code='4101'")->fetchColumn() >= 1, '4101 missing after cleanup');
acc_check((int) $db->query("SELECT COUNT(*) FROM workspaces WHERE slug=".$db->quote(strtolower($tag).'-ws'))->fetchColumn() === 0, 'disposable workspace leftover');
acc_check((int) $db->query('SELECT COUNT(*) FROM users WHERE email LIKE '.$db->quote(strtolower($tag).'%@example.test'))->fetchColumn() === 0, 'disposable root users leftover');
$erpUsersAfter = User::query()->orderBy('id')->get(['id', 'name', 'email', 'super_admin'])->toArray();
acc_check($erpUsersAfter === $erpUsersBefore, 'ErpSmart users leftover after cleanup');
$bindingsAfter = $db->query('SELECT id, erpsmart_user_id, excel_user_id, workspace_id, company_id, status FROM shell_actor_bindings ORDER BY id')->fetchAll();
acc_check($bindingsAfter === $bindingsBefore, 'shell_actor_bindings leftover after cleanup');
$excelUsersAfter = $db->query('SELECT id, name, email, status, role FROM users ORDER BY id')->fetchAll();
acc_check($excelUsersAfter === $excelUsersBefore, 'root users leftover after cleanup');

echo "SHELL WORKSPACE ACCESS TEST: PASS\n";
exit(0);
