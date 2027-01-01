<?php
/**
 * R17 / ED-WB-007 — ResourceTable saved views are the daily column/filter contract.
 * Shell is the product UI. Root LocalStorage / V3 user_table_preferences are not.
 * Temporary views and users are removed. Seeds stay. Does not post GL/stock/cash.
 *
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_saved_views_test.php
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
use Modules\AiBridge\Support\SorForms;
use Modules\Users\Models\User;

function sv_fail(string $msg): void
{
    if (isset($GLOBALS['sv_cleanup']) && is_callable($GLOBALS['sv_cleanup'])) {
        try {
            ($GLOBALS['sv_cleanup'])();
        } catch (Throwable $cleanupError) {
            fwrite(STDERR, "CLEANUP ERROR: ".$cleanupError->getMessage()."\n");
        }
        $GLOBALS['sv_cleanup'] = null;
    }
    if (class_exists('InProcessKernel', false)) {
        InProcessKernel::clearScope();
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function sv_ok(bool $ok, string $msg): void
{
    if (! $ok) {
        sv_fail($msg);
    }
}

sv_ok(SorForms::boot(), 'root kernel unavailable');
$db = pdo();
if ((string) $db->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    sv_fail('saved views test requires the exceldev_sor database');
}
sv_ok((string) config('aibridge.mcp_default', 'off') === 'off', 'MCP default off');

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
sv_ok($admin !== null, 'super admin missing');

$binding = collect(app(Modules\AiBridge\Services\RootAppGateway::class)->bindings((int) $admin->id))->firstWhere('usable', true);
sv_ok(is_array($binding), 'admin mapping missing');
$wid = (int) $binding['workspace_id'];
$cid = (int) $binding['company_id'];
$uid = (int) $binding['excel_user_id'];
sv_ok($wid === 1 && $cid === 1, 'admin mapping is not workspace 1 company 1');

$liveAdminBinding = $db->query(
    'SELECT id, erpsmart_user_id, excel_user_id, workspace_id, company_id, status FROM shell_actor_bindings WHERE erpsmart_user_id='.(int) $admin->id.' ORDER BY id'
)->fetchAll();
sv_ok($liveAdminBinding !== [], 'live admin mapping missing');
sv_ok((int) $db->query('SELECT COUNT(*) FROM shell_actor_bindings WHERE id=88 AND status=\'active\'')->fetchColumn() === 1, 'mapping 88 missing before test');
sv_ok((string) $db->query('SELECT status FROM ai_action_proposals WHERE id=1')->fetchColumn() === 'proposed', 'proposal 1 is not proposed before test');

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
    sv_ok($count === 1, $code.' fixture missing before test');
}

$http = function (?User $user, string $method, string $uri, array $payload = []) use ($app, $kernel): array {
    $app['auth']->forgetGuards();
    if ($user) {
        $app['auth']->guard('web')->setUser($user);
        $app['auth']->guard('sanctum')->setUser($user);
    }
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

$unwrap = static function (array $body): array {
    if (isset($body['data']) && is_array($body['data'])) {
        return $body['data'];
    }

    return $body;
};

$viewIds = static function (array $body) use ($unwrap): array {
    $rows = $unwrap($body);
    $ids = [];
    foreach ($rows as $row) {
        if (is_array($row) && isset($row['id'])) {
            $ids[] = (int) $row['id'];
        }
    }

    return $ids;
};

$rowCodes = static function (array $table): array {
    $codes = [];
    foreach ((array) ($table['data'] ?? []) as $row) {
        if (is_array($row) && isset($row['code'])) {
            $codes[] = (string) $row['code'];
        }
    }

    return $codes;
};

$findView = static function (array $views, int $id): ?array {
    foreach ($views as $view) {
        if (is_array($view) && (int) ($view['id'] ?? 0) === $id) {
            return $view;
        }
    }

    return null;
};

$tag = 'R17SV'.strtoupper(bin2hex(random_bytes(3)));
$createdViewIds = [];
$createdErp = [];
$createdExcel = [];
$createdMembers = [];
$createdBindings = [];

$cleanup = static function () use ($db, &$createdViewIds, &$createdErp, &$createdExcel, &$createdMembers, &$createdBindings, $admin, $liveAdminBinding, $tag): void {
    foreach ($createdViewIds as $id) {
        DB::table('data_view_user_configs')->where('data_view_id', (int) $id)->delete();
        DB::table('data_views')->where('id', (int) $id)->where('name', 'like', $tag.'%')->delete();
    }
    DB::table('data_views')->where('name', 'like', $tag.'%')->delete();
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
        DB::table('data_views')->where('user_id', (int) $uid)->where('name', 'like', $tag.'%')->delete();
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
$GLOBALS['sv_cleanup'] = $cleanup;

$makeErp = static function (string $suffix, bool $super) use (&$createdErp, $tag): User {
    $user = User::query()->create([
        'name' => $tag.' '.$suffix,
        'email' => strtolower($tag).'.'.$suffix.'@example.test',
        'password' => bcrypt('SavedView!234'),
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

try {
    [$status, , $unauthViewsRaw] = $http(null, 'GET', '/views/parties');
    sv_ok($status === 401, "unauthenticated views list returned $status");
    sv_ok(! str_contains($unauthViewsRaw, 'C-100'), 'unauthenticated views leaked C-100');
    [$status, , $unauthTableRaw] = $http(null, 'GET', '/parties/table');
    sv_ok($status === 401, "unauthenticated parties table returned $status");
    sv_ok(! str_contains($unauthTableRaw, 'C-100'), 'unauthenticated parties table leaked C-100');
    [$status] = $http(null, 'POST', '/views', ['identifier' => 'parties', 'name' => $tag.' anon']);
    sv_ok($status === 401, "unauthenticated view create returned $status");

    [$status, $partySettings, $partySettingsRaw] = $http($admin, 'GET', '/parties/table/settings');
    sv_ok($status === 200, "parties table settings returned $status: $partySettingsRaw");
    sv_ok(($partySettings['identifier'] ?? '') === 'parties', 'parties identifier is not parties');
    sv_ok(($partySettings['withViews'] ?? false) === true, 'parties table does not enable saved views');
    $partyDefault = $partySettings['views'][0] ?? null;
    sv_ok(is_array($partyDefault) && isset($partyDefault['config']['table']['columns']), 'parties default view config missing');

    [$status, $contactSettings, $contactSettingsRaw] = $http($admin, 'GET', '/contacts/table/settings');
    sv_ok($status === 200, "contacts table settings returned $status: $contactSettingsRaw");
    sv_ok(($contactSettings['identifier'] ?? '') === 'contacts', 'contacts identifier is not contacts');
    sv_ok(($contactSettings['withViews'] ?? false) === true, 'contacts table does not enable saved views');
    $contactDefault = $contactSettings['views'][0] ?? null;
    sv_ok(is_array($contactDefault) && isset($contactDefault['config']['table']), 'contacts default view config missing');

    $partyConfig = $partyDefault['config'];
    foreach ($partyConfig['table']['columns'] as $i => $col) {
        $attr = (string) ($col['attribute'] ?? '');
        if ($attr === 'mobile') {
            $partyConfig['table']['columns'][$i]['hidden'] = true;
        }
        if ($attr === 'code') {
            $partyConfig['table']['columns'][$i]['order'] = 1;
        }
        if ($attr === 'name') {
            $partyConfig['table']['columns'][$i]['order'] = 2;
        }
    }
    $partyRules = [[
        'condition' => 'all',
        'children' => [[
            'type' => 'rule',
            'query' => [
                'type' => 'text',
                'operator' => 'equal',
                'rule' => 'name',
                'operand' => null,
                'value' => 'مشتری سپهر',
            ],
        ]],
    ]];

    [$status, $createdParty, $createdPartyRaw] = $http($admin, 'POST', '/views', [
        'identifier' => 'parties',
        'name' => $tag.' parties',
        'is_shared' => false,
        'config' => $partyConfig,
        'rules' => $partyRules,
    ]);
    sv_ok($status === 201, "create parties view returned $status: $createdPartyRaw");
    $partyViewId = (int) ($createdParty['id'] ?? 0);
    sv_ok($partyViewId > 0, 'parties view id missing');
    $createdViewIds[] = $partyViewId;
    sv_ok((int) ($createdParty['user_id'] ?? 0) === (int) $admin->id, 'parties view is not scoped to admin');
    sv_ok(($createdParty['is_shared'] ?? true) === false, 'parties view was shared');

    [$status, $listedParty] = $http($admin, 'GET', '/views/parties');
    sv_ok($status === 200, "list parties views returned $status");
    sv_ok(in_array($partyViewId, $viewIds($listedParty), true), 'created parties view missing from list');

    [$status] = $http($admin, 'POST', '/views/parties/config/open', [
        (string) $partyViewId => true,
    ]);
    sv_ok(in_array($status, [200, 204], true), "open parties view returned $status");

    [$status, $partyReload, $partyReloadRaw] = $http($admin, 'GET', '/parties/table/settings');
    sv_ok($status === 200, "reload parties settings returned $status: $partyReloadRaw");
    $reloaded = $findView((array) ($partyReload['views'] ?? []), $partyViewId);
    sv_ok(is_array($reloaded), 'saved parties view missing after reload-equivalent GET');
    sv_ok(($reloaded['name'] ?? '') === $tag.' parties', 'saved parties view name changed after reload');
    $hiddenMobile = null;
    $codeOrder = null;
    $nameOrder = null;
    foreach ((array) ($reloaded['config']['table']['columns'] ?? []) as $col) {
        if (($col['attribute'] ?? '') === 'mobile') {
            $hiddenMobile = $col['hidden'] ?? null;
        }
        if (($col['attribute'] ?? '') === 'code') {
            $codeOrder = $col['order'] ?? null;
        }
        if (($col['attribute'] ?? '') === 'name') {
            $nameOrder = $col['order'] ?? null;
        }
    }
    sv_ok($hiddenMobile === true, 'parties view did not persist hidden mobile column');
    sv_ok((int) $codeOrder === 1 && (int) $nameOrder === 2, 'parties view did not persist column order');
    sv_ok(($reloaded['is_open_for_user'] ?? false) === true, 'saved parties view was not open after reload');

    $contactConfig = $contactDefault['config'] ?? [];
    [$status, $createdContact, $createdContactRaw] = $http($admin, 'POST', '/views', [
        'identifier' => 'contacts',
        'name' => $tag.' contacts',
        'is_shared' => false,
        'config' => $contactConfig,
        'rules' => $contactDefault['rules'] ?? [],
    ]);
    sv_ok($status === 201, "create contacts view returned $status: $createdContactRaw");
    $contactViewId = (int) ($createdContact['id'] ?? 0);
    sv_ok($contactViewId > 0, 'contacts view id missing');
    $createdViewIds[] = $contactViewId;

    [$status, $listedContact] = $http($admin, 'GET', '/views/contacts');
    sv_ok($status === 200, "list contacts views returned $status");
    sv_ok(in_array($contactViewId, $viewIds($listedContact), true), 'created contacts view missing from list');
    [$status, $contactReload] = $http($admin, 'GET', '/contacts/table/settings');
    sv_ok($status === 200, "reload contacts settings returned $status");
    sv_ok(is_array($findView((array) ($contactReload['views'] ?? []), $contactViewId)), 'saved contacts view missing after reload-equivalent GET');

    [$status, $partyTable, $partyTableRaw] = $http($admin, 'GET', '/parties/table', ['per_page' => 25]);
    sv_ok($status === 200, "parties table returned $status: $partyTableRaw");
    $codes = $rowCodes($partyTable);
    sv_ok(in_array('C-100', $codes, true) && in_array('S-200', $codes, true), 'mapped admin parties list missed C-100/S-200');

    [$status, $searchHit] = $http($admin, 'GET', '/parties/table', ['q' => 'C-100', 'per_page' => 25]);
    sv_ok($status === 200, "parties search C-100 returned $status");
    sv_ok($rowCodes($searchHit) === ['C-100'] || in_array('C-100', $rowCodes($searchHit), true), 'parties search C-100 missed the seed');
    sv_ok(! in_array('S-200', $rowCodes($searchHit), true), 'parties search C-100 also returned S-200');

    [$status, $searchEmpty, $searchEmptyRaw] = $http($admin, 'GET', '/parties/table', ['q' => $tag.'-NO-MATCH', 'per_page' => 25]);
    sv_ok($status === 200, "parties empty search returned $status");
    sv_ok((int) ($searchEmpty['meta']['total'] ?? -1) === 0, 'parties empty search total was not 0');
    sv_ok(($searchEmpty['data'] ?? null) === [], 'parties empty search data was not empty');
    sv_ok(! str_contains($searchEmptyRaw, 'C-100') && ! str_contains($searchEmptyRaw, 'S-200'), 'parties empty search leaked seed rows');

    [$status, $filtered] = $http($admin, 'GET', '/parties/table', [
        'view' => $partyViewId,
        'filters' => $partyRules,
        'per_page' => 25,
    ]);
    sv_ok($status === 200, "parties name filter returned $status");
    sv_ok(in_array('C-100', $rowCodes($filtered), true), 'parties name filter missed C-100');
    sv_ok(! in_array('S-200', $rowCodes($filtered), true), 'parties name filter returned S-200');

    [$status, $contactEmpty] = $http($admin, 'GET', '/contacts/table', ['q' => $tag.'-NO-MATCH', 'per_page' => 25]);
    sv_ok($status === 200, "contacts empty search returned $status");
    sv_ok((int) ($contactEmpty['meta']['total'] ?? -1) === 0, 'contacts empty search total was not 0');
    sv_ok(($contactEmpty['data'] ?? null) === [], 'contacts empty search data was not empty');

    $other = $makeErp('other', false);
    [$status, $otherListed] = $http($other, 'GET', '/views/parties');
    sv_ok($status === 200, "other user parties views returned $status");
    sv_ok(! in_array($partyViewId, $viewIds($otherListed), true), 'private parties view leaked to another user');
    [$status] = $http($other, 'PUT', '/views/'.$partyViewId, ['name' => $tag.' hijack']);
    sv_ok($status === 403, "other user update private view returned $status");
    [$status, $still] = $http($admin, 'GET', '/views/parties');
    $stillView = $findView($unwrap($still), $partyViewId);
    sv_ok(is_array($stillView) && ($stillView['name'] ?? '') === $tag.' parties', 'private parties view was changed by another user');

    $unmapped = $makeErp('unmapped', true);
    [$status, $unmapTable, $unmapRaw] = $http($unmapped, 'GET', '/parties/table', ['per_page' => 25]);
    sv_ok(in_array($status, [200, 403], true), "unmapped parties table returned $status");
    sv_ok(! str_contains($unmapRaw, 'C-100') && ! str_contains($unmapRaw, 'S-200'), 'unmapped parties table leaked SoR rows');
    if ($status === 200) {
        sv_ok($rowCodes($unmapTable) === [], 'unmapped parties table returned rows');
    }

    $company3 = $makeErp('company3', true);
    $company3Excel = $makeExcel('company3');
    $adminRole = (int) $db->query('SELECT role_id FROM workspace_members WHERE workspace_id='.(int) $wid.' AND user_id='.(int) $uid)->fetchColumn();
    sv_ok($adminRole > 0, 'admin workspace role missing');
    $db->prepare("INSERT INTO workspace_members (workspace_id, user_id, role_id, status) VALUES (?, ?, ?, 'active')")
        ->execute([$wid, $company3Excel, $adminRole]);
    $createdMembers[] = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at) VALUES (?,?,?,?,\'active\',NOW(),NOW())')
        ->execute([(int) $company3->id, $company3Excel, $wid, 3]);
    $createdBindings[] = (int) $db->lastInsertId();
    [$status, $c3Table, $c3Raw] = $http($company3, 'GET', '/parties/table', ['per_page' => 25]);
    sv_ok(in_array($status, [200, 403], true), "company 3 parties table returned $status");
    sv_ok(! str_contains($c3Raw, 'C-100') && ! str_contains($c3Raw, 'S-200'), 'company 3 parties table leaked company 1 seeds');
    if ($status === 200) {
        sv_ok(! in_array('C-100', $rowCodes($c3Table), true), 'company 3 parties list included C-100');
    }

    [$status] = $http($admin, 'DELETE', '/views/'.$partyViewId);
    sv_ok($status === 204, "delete parties view returned $status");
    [$status] = $http($admin, 'DELETE', '/views/'.$contactViewId);
    sv_ok($status === 204, "delete contacts view returned $status");
    $createdViewIds = [];

    $cleanup();
    $GLOBALS['sv_cleanup'] = null;

    sv_ok((int) DB::table('data_views')->where('name', 'like', $tag.'%')->count() === 0, 'temporary views were not removed');
    sv_ok((int) $db->query('SELECT COUNT(*) FROM shell_actor_bindings WHERE id=88 AND status=\'active\'')->fetchColumn() === 1, 'mapping 88 changed');
    sv_ok((string) $db->query('SELECT status FROM ai_action_proposals WHERE id=1')->fetchColumn() === 'proposed', 'proposal 1 status changed');
    foreach ($fixtureCounts as $code => $countBefore) {
        $code = (string) $code;
        $now = match ($code) {
            'C-100', 'S-200' => (int) $db->query('SELECT COUNT(*) FROM acc_parties WHERE code='.$db->quote($code))->fetchColumn(),
            'SKU-1' => (int) $db->query("SELECT COUNT(*) FROM acc_items WHERE code='SKU-1'")->fetchColumn(),
            'WH-1' => (int) $db->query("SELECT COUNT(*) FROM acc_warehouses WHERE code='WH-1'")->fetchColumn(),
            'INV-1' => (int) $db->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn(),
            'BNK-1' => (int) $db->query("SELECT COUNT(*) FROM acc_cash_accounts WHERE code='BNK-1'")->fetchColumn(),
            'CHK-100' => (int) $db->query("SELECT COUNT(*) FROM acc_checks WHERE check_no='CHK-100'")->fetchColumn(),
            default => (int) $db->query('SELECT COUNT(*) FROM acc_accounts WHERE code='.$db->quote($code))->fetchColumn(),
        };
        sv_ok($now === $countBefore, $code.' fixture changed');
    }

    echo "UNAUTHENTICATED 401: PASS\n";
    echo "PARTIES VIEW CREATE AND RELOAD: PASS\n";
    echo "CONTACTS VIEW CREATE AND RELOAD: PASS\n";
    echo "LIST FILTER SEARCH: PASS\n";
    echo "EMPTY SEARCH: PASS\n";
    echo "PRIVATE VIEW SCOPE: PASS\n";
    echo "COMPANY SCOPE NO LEAK: PASS\n";
    echo "SEEDS INTACT: PASS\n";
    echo "CLEANUP: PASS\n";
    echo "SHELL SAVED VIEWS TEST: PASS\n";
    exit(0);
} catch (Throwable $e) {
    sv_fail($e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
}
