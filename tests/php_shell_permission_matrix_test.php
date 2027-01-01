<?php
/**
 * P09 — two-layer permission matrix over the ErpSmart HTTP contract.
 * Four denied states stay distinct, do not leak SoR fixtures, and do not write.
 * Super-admin without mapping must not see C-100. Temporary users/bindings are removed.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_permission_matrix_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Modules\AiBridge\Support\ShellPermission;
use Modules\AiBridge\Support\SorForms;
use Modules\Users\Models\User;
use Spatie\Permission\Models\Permission;

function perm_fail(string $msg): void
{
    if (isset($GLOBALS['perm_cleanup']) && is_callable($GLOBALS['perm_cleanup'])) {
        ($GLOBALS['perm_cleanup'])();
        $GLOBALS['perm_cleanup'] = null;
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function perm_check(bool $ok, string $msg): void
{
    if (! $ok) {
        perm_fail($msg);
    }
}

perm_check(SorForms::boot(), 'root kernel unavailable');
$db = pdo();
if ((string) $db->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    perm_fail('permission matrix test requires the exceldev_sor database');
}

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
perm_check($admin !== null, 'super admin missing');

$messages = [
    'erpsmart_permission_denied' => ShellPermission::message('erpsmart_permission_denied'),
    'permission_denied' => ShellPermission::message('permission_denied'),
    'scope_unmapped' => ShellPermission::message('scope_unmapped'),
    'scope_required' => ShellPermission::message('scope_required'),
    'membership_revoked' => ShellPermission::message('membership_revoked'),
];
perm_check(count(array_unique(array_values($messages))) === 5, 'permission messages collapsed');
foreach (['erpsmart_permission_denied', 'permission_denied', 'scope_unmapped', 'membership_revoked'] as $code) {
    perm_check(preg_match('/\p{Arabic}/u', $messages[$code]) === 1, $code.' message is not Persian');
}

$liveAdminBinding = $db->query(
    'SELECT id, erpsmart_user_id, excel_user_id, workspace_id, company_id, status FROM shell_actor_bindings WHERE erpsmart_user_id='.(int) $admin->id.' ORDER BY id'
)->fetchAll();
perm_check($liveAdminBinding !== [], 'live admin mapping missing');

$fixtureNeedles = ['C-100', 'S-200', 'SKU-1', 'WH-1', 'INV-1', 'BNK-1', 'CHK-100'];
$fixtureCounts = [
    'C-100' => (int) $db->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn(),
    'S-200' => (int) $db->query("SELECT COUNT(*) FROM acc_parties WHERE code='S-200'")->fetchColumn(),
    'SKU-1' => (int) $db->query("SELECT COUNT(*) FROM acc_items WHERE code='SKU-1'")->fetchColumn(),
    'WH-1' => (int) $db->query("SELECT COUNT(*) FROM acc_warehouses WHERE code='WH-1'")->fetchColumn(),
    'INV-1' => (int) $db->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn(),
    'BNK-1' => (int) $db->query("SELECT COUNT(*) FROM acc_cash_accounts WHERE code='BNK-1'")->fetchColumn(),
    'CHK-100' => (int) $db->query("SELECT COUNT(*) FROM acc_checks WHERE check_no='CHK-100'")->fetchColumn(),
    '1101' => (int) $db->query("SELECT COUNT(*) FROM acc_accounts WHERE code='1101'")->fetchColumn(),
    '4101' => (int) $db->query("SELECT COUNT(*) FROM acc_accounts WHERE code='4101'")->fetchColumn(),
];
foreach ($fixtureCounts as $code => $count) {
    perm_check($count === 1, $code.' fixture missing before test');
}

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

$leaks = static function (string $raw) use ($fixtureNeedles): array {
    $hits = [];
    foreach ($fixtureNeedles as $code) {
        if (str_contains($raw, $code)) {
            $hits[] = $code;
        }
    }

    return $hits;
};

$tag = 'P09PERM'.strtoupper(bin2hex(random_bytes(3)));
$createdErp = [];
$createdExcel = [];
$createdRoles = [];
$createdMembers = [];
$createdBindings = [];

$cleanup = static function () use ($db, &$createdErp, &$createdExcel, &$createdRoles, &$createdMembers, &$createdBindings, $admin, $liveAdminBinding): void {
    foreach ($createdBindings as $id) {
        $db->prepare('DELETE FROM shell_actor_bindings WHERE id=?')->execute([(int) $id]);
    }
    $schema = (string) DB::connection()->getDatabaseName();
    $prefix = (string) DB::connection()->getTablePrefix();
    $fkRows = DB::select(
        'SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA=? AND REFERENCED_TABLE_NAME=? AND REFERENCED_COLUMN_NAME=?',
        [$schema, $prefix.'users', 'id']
    );
    foreach ($createdErp as $uid) {
        $db->prepare('DELETE FROM shell_actor_bindings WHERE erpsmart_user_id=?')->execute([(int) $uid]);
        foreach ($fkRows as $fk) {
            $table = (string) $fk->TABLE_NAME;
            $column = (string) $fk->COLUMN_NAME;
            if ($table === $prefix.'users') {
                continue;
            }
            try {
                DB::table(substr($table, strlen($prefix)))->where($column, (int) $uid)->delete();
            } catch (Throwable) {
            }
        }
        User::query()->whereKey($uid)->delete();
    }
    foreach ($createdMembers as $id) {
        $db->prepare('DELETE FROM workspace_members WHERE id=?')->execute([(int) $id]);
    }
    foreach ($createdExcel as $id) {
        $db->prepare('DELETE FROM workspace_members WHERE user_id=?')->execute([(int) $id]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([(int) $id]);
    }
    foreach ($createdRoles as $id) {
        $db->prepare('DELETE FROM workspace_role_permissions WHERE role_id=?')->execute([(int) $id]);
        $db->prepare('DELETE FROM workspace_roles WHERE id=?')->execute([(int) $id]);
    }
    $keepIds = array_map(static fn (array $row): int => (int) $row['id'], $liveAdminBinding);
    if ($keepIds !== []) {
        $in = implode(',', $keepIds);
        $db->exec('DELETE FROM shell_actor_bindings WHERE erpsmart_user_id='.(int) $admin->id.' AND id NOT IN ('.$in.')');
        foreach ($liveAdminBinding as $row) {
            $db->prepare('UPDATE shell_actor_bindings SET excel_user_id=?, workspace_id=?, company_id=?, status=?, updated_at=NOW() WHERE id=?')
                ->execute([(int) $row['excel_user_id'], (int) $row['workspace_id'], (int) $row['company_id'], (string) $row['status'], (int) $row['id']]);
        }
    }
};
$GLOBALS['perm_cleanup'] = $cleanup;

$makeErp = static function (string $suffix, bool $super) use (&$createdErp, $tag): User {
    $user = User::query()->create([
        'name' => $tag.' '.$suffix,
        'email' => strtolower($tag).'.'.$suffix.'@example.test',
        'password' => bcrypt('PermTest!234'),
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

$makeExcel = static function (string $suffix) use ($db, &$createdExcel, $tag): int {
    $db->prepare("INSERT INTO users (name, email, status, password_hash, is_platform_admin, role) VALUES (?,?,?,?,0,'viewer')")
        ->execute([$tag.' '.$suffix, strtolower($tag).'.'.$suffix.'@excel.test', 'active', password_hash('x', PASSWORD_BCRYPT)]);
    $id = (int) $db->lastInsertId();
    $createdExcel[] = $id;

    return $id;
};

$grantSpatie = static function (User $user): void {
    foreach (['accounting.master.view', 'sales.view', 'accounting.view', 'inventory.view', 'purchasing.view', 'ai.use'] as $perm) {
        perm_check(Permission::query()->where('name', $perm)->exists(), 'Spatie permission missing: '.$perm);
        $user->givePermissionTo($perm);
    }
};

$assertNoLeak = static function (User $user, string $label) use ($get, $leaks): void {
    foreach (['/parties/table', '/sales-docs/table', '/cash-accounts/table', '/items/table', '/acc-warehouses/table', '/acc-checks/table'] as $uri) {
        [$status, , $raw] = $get($user, $uri);
        perm_check(in_array($status, [200, 403], true), "$label $uri returned $status");
        perm_check($leaks($raw) === [], "$label $uri leaked ".implode(',', $leaks($raw)));
    }
};

$assertNoWrite = static function (User $user, string $label) use ($api, $db, $tag): void {
    $before = (int) $db->query('SELECT COUNT(*) FROM acc_parties')->fetchColumn();
    [$status] = $api($user, 'POST', '/parties', [
        'code' => $tag.$label,
        'name' => $tag.' blocked '.$label,
        'party_type' => 'customer',
        'idempotency_key' => $tag.'-'.$label,
    ]);
    perm_check(in_array($status, [403, 422], true), "$label write returned $status");
    perm_check((int) $db->query('SELECT COUNT(*) FROM acc_parties')->fetchColumn() === $before, "$label write inserted a party");
    perm_check((int) $db->query('SELECT COUNT(*) FROM acc_parties WHERE code='.$db->quote($tag.$label))->fetchColumn() === 0, "$label write stored the tagged party");
};

try {
    [$status, $adminParties, $adminRaw] = $get($admin, '/parties/table');
    perm_check($status === 200, "admin parties table returned $status");
    perm_check(str_contains($adminRaw, 'C-100'), 'mapped admin could not see C-100');

    $nospatsie = $makeErp('nospatsie', false);
    $noroot = $makeErp('noroot', false);
    $grantSpatie($noroot);
    $unmapped = $makeErp('unmapped', true);
    $revoked = $makeErp('revoked', false);
    $grantSpatie($revoked);
    $noscope = $makeErp('noscope', false);
    $grantSpatie($noscope);

    $norootExcel = $makeExcel('noroot');
    $revokedExcel = $makeExcel('revoked');
    $db->prepare('INSERT INTO workspace_roles (workspace_id, name, role_key) VALUES (1, ?, ?)')
        ->execute([$tag.' empty', strtolower($tag).'_empty']);
    $emptyRole = (int) $db->lastInsertId();
    $createdRoles[] = $emptyRole;
    $db->prepare("INSERT INTO workspace_members (workspace_id, user_id, role_id, status) VALUES (1, ?, ?, 'active')")
        ->execute([$norootExcel, $emptyRole]);
    $createdMembers[] = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO workspace_members (workspace_id, user_id, role_id, status) VALUES (1, ?, ?, 'active')")
        ->execute([$revokedExcel, $emptyRole]);
    $createdMembers[] = (int) $db->lastInsertId();

    $bind = $db->prepare('INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at) VALUES (?,?,1,1,?,NOW(),NOW())');
    $bind->execute([(int) $nospatsie->id, 1, 'active']);
    $createdBindings[] = (int) $db->lastInsertId();
    $bind->execute([(int) $noroot->id, $norootExcel, 'active']);
    $createdBindings[] = (int) $db->lastInsertId();
    $bind->execute([(int) $revoked->id, $revokedExcel, 'active']);
    $createdBindings[] = (int) $db->lastInsertId();
    $bind->execute([(int) $noscope->id, 1, 'active']);
    $createdBindings[] = (int) $db->lastInsertId();

    [$status, $caps] = $get($nospatsie, '/aibridge/sor/parties/capabilities');
    perm_check($status === 200, "nospatsie capabilities returned $status");
    perm_check(($caps['denial'] ?? '') === 'erpsmart_permission_denied', 'nospatsie denial was '.($caps['denial'] ?? ''));
    perm_check(($caps['message'] ?? '') === $messages['erpsmart_permission_denied'], 'nospatsie message mismatch');
    [$status] = $get($nospatsie, '/parties');
    perm_check($status === 403, "nospatsie index returned $status");
    $assertNoLeak($nospatsie, 'nospatsie');
    $assertNoWrite($nospatsie, 'nospatsie');
    [$status, $read] = $get($nospatsie, '/aibridge/operations/read', [
        'tool' => 'search_parties', 'query' => 'C-100', 'workspace_id' => 1, 'company_id' => 1,
    ]);
    perm_check($status === 403 && ($read['error'] ?? '') === 'erpsmart_permission_denied', 'nospatsie read error '.($read['error'] ?? (string) $status));
    [$status, $plane] = $get($nospatsie, '/aibridge/assistant/plane', ['workspace_id' => 1, 'company_id' => 1]);
    perm_check($status === 403 && ($plane['error'] ?? '') === 'erpsmart_permission_denied', 'nospatsie assistant error '.($plane['error'] ?? (string) $status));

    [$status, $scopeRoot] = $get($noroot, '/aibridge/scope');
    perm_check($status === 200, "noroot scope returned $status");
    $usableRoot = array_values(array_filter($scopeRoot['bindings'] ?? [], static fn ($row) => ! empty($row['usable'])));
    perm_check(count($usableRoot) === 1, 'noroot mapping was not usable');
    perm_check(($usableRoot[0]['permissions'] ?? ['x']) === [], 'noroot role still had permissions');
    [$status, $caps] = $get($noroot, '/aibridge/sor/parties/capabilities');
    perm_check($status === 200, "noroot capabilities returned $status");
    perm_check(($caps['denial'] ?? '') === 'permission_denied', 'noroot denial was '.($caps['denial'] ?? ''));
    perm_check(($caps['message'] ?? '') === $messages['permission_denied'], 'noroot message mismatch');
    $assertNoLeak($noroot, 'noroot');
    $assertNoWrite($noroot, 'noroot');
    [$status, $read, $raw] = $get($noroot, '/aibridge/operations/read', [
        'tool' => 'search_parties', 'query' => 'C-100', 'workspace_id' => 1, 'company_id' => 1,
    ]);
    perm_check($status === 403 && ($read['error'] ?? '') === 'permission_denied', 'noroot read error '.($read['error'] ?? (string) $status));
    perm_check($leaks($raw) === [], 'noroot search leaked SoR');
    [$status, $salesCaps] = $get($noroot, '/aibridge/sor/sales-docs/capabilities');
    perm_check(($salesCaps['denial'] ?? '') === 'permission_denied', 'noroot sales denial was '.($salesCaps['denial'] ?? ''));

    [$status, $scopeEmpty] = $get($unmapped, '/aibridge/scope');
    perm_check($status === 200, "unmapped scope returned $status");
    $usableEmpty = array_values(array_filter($scopeEmpty['bindings'] ?? [], static fn ($row) => ! empty($row['usable'])));
    perm_check($usableEmpty === [], 'unmapped super-admin received a usable mapping');
    perm_check(empty($scopeEmpty['company_id']), 'unmapped super-admin received a default company');
    [$status, $caps] = $get($unmapped, '/aibridge/sor/parties/capabilities');
    perm_check($status === 200, "unmapped capabilities returned $status");
    perm_check(($caps['denial'] ?? '') === 'scope_unmapped', 'unmapped denial was '.($caps['denial'] ?? ''));
    perm_check(($caps['message'] ?? '') === $messages['scope_unmapped'], 'unmapped message mismatch');
    $assertNoLeak($unmapped, 'unmapped');
    $assertNoWrite($unmapped, 'unmapped');
    [$status, $read, $raw] = $get($unmapped, '/aibridge/operations/read', [
        'tool' => 'search_parties', 'query' => 'C-100', 'workspace_id' => 1, 'company_id' => 1,
    ]);
    perm_check($status === 403 && ($read['error'] ?? '') === 'scope_unmapped', 'unmapped read error '.($read['error'] ?? (string) $status));
    perm_check($leaks($raw) === [], 'unmapped search leaked C-100');
    [$status, $chat] = $api($unmapped, 'POST', '/aibridge/chat', ['message' => 'مانده مشتری']);
    $chatError = (string) ($chat['tool_result']['error'] ?? $chat['error'] ?? '');
    $chatReply = (string) ($chat['reply'] ?? '');
    perm_check(
        $chatError === 'scope_required' || $chatError === 'scope_unmapped' || str_contains($chatReply, 'نگاشت') || str_contains($chatReply, 'شرکت'),
        'unmapped chat did not refuse missing scope: '.json_encode($chat, JSON_UNESCAPED_UNICODE)
    );
    perm_check($leaks(json_encode($chat['tool_result'] ?? [], JSON_UNESCAPED_UNICODE)) === [], 'unmapped chat leaked SoR rows');
    [$status, $missing] = $get($unmapped, '/aibridge/assistant/plane');
    perm_check($status === 422 && ($missing['error'] ?? '') === 'scope_required', 'missing company ids returned '.($missing['error'] ?? (string) $status));

    [$status, $caps] = $get($noscope, '/aibridge/sor/parties/capabilities');
    perm_check(($caps['denial'] ?? '') === '' || ($caps['denial'] ?? null) === null, 'single mapping should resolve for noscope user');

    $db->prepare("UPDATE workspace_members SET status='removed' WHERE user_id=?")->execute([$revokedExcel]);
    [$status, $scopeRev] = $get($revoked, '/aibridge/scope');
    perm_check($status === 200, "revoked scope returned $status");
    $revRows = $scopeRev['bindings'] ?? [];
    perm_check($revRows !== [] && empty($revRows[0]['usable']) && ($revRows[0]['reason'] ?? '') === 'membership_revoked', 'revoked binding reason was '.json_encode($revRows, JSON_UNESCAPED_UNICODE));
    [$status, $caps] = $get($revoked, '/aibridge/sor/parties/capabilities');
    perm_check(($caps['denial'] ?? '') === 'membership_revoked', 'revoked denial was '.($caps['denial'] ?? ''));
    perm_check(($caps['message'] ?? '') === $messages['membership_revoked'], 'revoked message mismatch');
    $assertNoLeak($revoked, 'revoked');
    $assertNoWrite($revoked, 'revoked');
    [$status, $read] = $get($revoked, '/aibridge/operations/read', [
        'tool' => 'search_parties', 'query' => 'C-100', 'workspace_id' => 1, 'company_id' => 1,
    ]);
    perm_check($status === 403 && ($read['error'] ?? '') === 'membership_revoked', 'revoked read error '.($read['error'] ?? (string) $status));

    $distinct = [
        $messages['erpsmart_permission_denied'],
        $messages['permission_denied'],
        $messages['scope_unmapped'],
        $messages['membership_revoked'],
    ];
    perm_check(count(array_unique($distinct)) === 4, 'the four denied states did not keep distinct messages');
} catch (Throwable $e) {
    $cleanup();
    perm_fail($e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
}

$cleanup();
foreach ($fixtureCounts as $code => $count) {
    $now = match ($code) {
        'C-100', 'S-200' => (int) $db->query("SELECT COUNT(*) FROM acc_parties WHERE code=".$db->quote((string) $code))->fetchColumn(),
        'SKU-1' => (int) $db->query("SELECT COUNT(*) FROM acc_items WHERE code='SKU-1'")->fetchColumn(),
        'WH-1' => (int) $db->query("SELECT COUNT(*) FROM acc_warehouses WHERE code='WH-1'")->fetchColumn(),
        'INV-1' => (int) $db->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn(),
        'BNK-1' => (int) $db->query("SELECT COUNT(*) FROM acc_cash_accounts WHERE code='BNK-1'")->fetchColumn(),
        'CHK-100' => (int) $db->query("SELECT COUNT(*) FROM acc_checks WHERE check_no='CHK-100'")->fetchColumn(),
        default => (int) $db->query('SELECT COUNT(*) FROM acc_accounts WHERE code='.$db->quote((string) $code))->fetchColumn(),
    };
    perm_check($now === 1, $code.' fixture missing after cleanup');
}
perm_check((int) $db->query("SELECT COUNT(*) FROM acc_parties WHERE code LIKE ".$db->quote($tag.'%'))->fetchColumn() === 0, 'tagged party remained');
perm_check(User::query()->where('email', 'like', strtolower($tag).'%')->count() === 0, 'temporary ErpSmart user remained');
echo "SHELL PERMISSION MATRIX TEST: PASS\n";
exit(0);
