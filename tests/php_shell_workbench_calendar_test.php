<?php
/**
 * R16 / ED-WB-001 — workbench Jalali calendar contract.
 * /workbench/calendar stays a month grid of daily work and monthly deadlines.
 * Product home remains /dashboard. Temporary fixtures are removed. Seeds stay.
 *
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_workbench_calendar_test.php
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

function cal_fail(string $msg): void
{
    if (isset($GLOBALS['cal_cleanup']) && is_callable($GLOBALS['cal_cleanup'])) {
        ($GLOBALS['cal_cleanup'])();
        $GLOBALS['cal_cleanup'] = null;
    }
    if (class_exists('InProcessKernel', false)) {
        InProcessKernel::clearScope();
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function cal_ok(bool $ok, string $msg): void
{
    if (! $ok) {
        cal_fail($msg);
    }
}

cal_ok(SorForms::boot(), 'root kernel unavailable');
$db = pdo();
if ((string) $db->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    cal_fail('workbench calendar test requires the exceldev_sor database');
}
cal_ok(class_exists('Jalali'), 'Jalali loaded');
cal_ok((string) config('aibridge.mcp_default', 'off') === 'off', 'MCP default off');

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
cal_ok($admin !== null, 'super admin missing');

$binding = collect(app(Modules\AiBridge\Services\RootAppGateway::class)->bindings((int) $admin->id))->firstWhere('usable', true);
cal_ok(is_array($binding), 'admin mapping missing');
$wid = (int) $binding['workspace_id'];
$cid = (int) $binding['company_id'];
$uid = (int) $binding['excel_user_id'];
cal_ok($wid === 1 && $cid === 1, 'admin mapping is not workspace 1 company 1');

$liveAdminBinding = $db->query(
    'SELECT id, erpsmart_user_id, excel_user_id, workspace_id, company_id, status FROM shell_actor_bindings WHERE erpsmart_user_id='.(int) $admin->id.' ORDER BY id'
)->fetchAll();
cal_ok($liveAdminBinding !== [], 'live admin mapping missing');
cal_ok((int) $db->query('SELECT COUNT(*) FROM shell_actor_bindings WHERE id=88 AND status=\'active\'')->fetchColumn() === 1, 'mapping 88 missing before test');
cal_ok((string) $db->query('SELECT status FROM ai_action_proposals WHERE id=1')->fetchColumn() === 'proposed', 'proposal 1 is not proposed before test');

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
    cal_ok($count === 1, $code.' fixture missing before test');
}

$seedDaily = $db->query('SELECT id, workspace_id, company_id, plan_date, work_description FROM daily_plans WHERE id IN (1,2) ORDER BY id')->fetchAll();
cal_ok(count($seedDaily) === 2, 'seed daily plans missing');
cal_ok((int) $seedDaily[0]['id'] === 1 && (int) $seedDaily[0]['company_id'] === 1 && (string) $seedDaily[0]['plan_date'] === '2026-12-28', 'daily plan 1 seed changed');
cal_ok((int) $seedDaily[1]['id'] === 2 && (int) $seedDaily[1]['company_id'] === 3 && (string) $seedDaily[1]['plan_date'] === '2026-12-28', 'daily plan 2 seed changed');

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

$dayByDate = static function (array $payload, string $ymd): ?array {
    foreach ((array) ($payload['days'] ?? []) as $day) {
        if ((string) ($day['date'] ?? '') === $ymd) {
            return $day;
        }
    }

    return null;
};

$eventIds = static function (array $payload, string $source): array {
    $ids = [];
    foreach ((array) ($payload['days'] ?? []) as $day) {
        foreach ((array) ($day['events'] ?? []) as $event) {
            if ((string) ($event['source'] ?? '') === $source) {
                $ids[] = (int) ($event['id'] ?? 0);
            }
        }
    }

    return $ids;
};

$tag = 'R16CAL'.strtoupper(bin2hex(random_bytes(3)));
$createdErp = [];
$createdExcel = [];
$createdRoles = [];
$createdMembers = [];
$createdBindings = [];
$createdDaily = [];
$createdMonthly = [];

$cleanup = static function () use (
    $db,
    &$createdErp,
    &$createdExcel,
    &$createdRoles,
    &$createdMembers,
    &$createdBindings,
    &$createdDaily,
    &$createdMonthly,
    $admin,
    $liveAdminBinding,
    $tag
): void {
    $db->prepare('DELETE FROM daily_plans WHERE work_description LIKE ?')->execute([$tag.'%']);
    $db->prepare('DELETE FROM monthly_plans WHERE work_type LIKE ?')->execute([$tag.'%']);
    foreach ($createdDaily as $id) {
        $db->prepare('DELETE FROM daily_plans WHERE id=?')->execute([(int) $id]);
    }
    foreach ($createdMonthly as $id) {
        $db->prepare('DELETE FROM monthly_plans WHERE id=?')->execute([(int) $id]);
    }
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
    foreach ($createdErp as $id) {
        $db->prepare('DELETE FROM shell_actor_bindings WHERE erpsmart_user_id=?')->execute([(int) $id]);
        foreach ($fkRows as $fk) {
            $table = (string) $fk->TABLE_NAME;
            $column = (string) $fk->COLUMN_NAME;
            if ($table === $prefix.'users') {
                continue;
            }
            try {
                DB::table(substr($table, strlen($prefix)))->where($column, (int) $id)->delete();
            } catch (Throwable) {
            }
        }
        User::query()->whereKey($id)->delete();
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
$GLOBALS['cal_cleanup'] = $cleanup;

$makeErp = static function (string $suffix, bool $super) use (&$createdErp, $tag): User {
    $user = User::query()->create([
        'name' => $tag.' '.$suffix,
        'email' => strtolower($tag).'.'.$suffix.'@example.test',
        'password' => bcrypt('CalTest!234'),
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
    $routes = (string) file_get_contents($root.'/erpsmart/modules/Core/resources/js/router/routes.js');
    cal_ok(str_contains($routes, "path: '/dashboard'") && str_contains($routes, "alias: '/'"), 'dashboard is not the product home route');
    cal_ok(! preg_match("/path:\\s*'\\/dashboard'[\\s\\S]{0,80}workbench\\/calendar/", $routes), 'dashboard home was pointed at the workbench calendar');
    $vue = (string) file_get_contents($root.'/erpsmart/modules/Workbench/resources/js/views/WorkbenchPage.vue');
    cal_ok(str_contains($vue, 'faTitle(data.title)'), 'calendar month title is not Jalali-digit formatted');
    cal_ok(str_contains($vue, 'daily-plans') && str_contains($vue, 'monthly-plans'), 'calendar click-through to related rows is missing');

    [$status, , $anonRaw] = $http(null, 'GET', '/aibridge/workbench/calendar', ['year' => 1405, 'month' => 10]);
    cal_ok($status === 401, "anonymous calendar returned $status: $anonRaw");
    cal_ok(! str_contains($anonRaw, 'کنترل کارهای سررسید'), 'anonymous calendar leaked daily work');

    $denied = $makeErp('denied', false);
    $deniedExcel = $makeExcel('denied');
    $db->prepare('INSERT INTO workspace_roles (workspace_id, name, role_key) VALUES (?, ?, ?)')
        ->execute([$wid, $tag.' empty', strtolower($tag).'_empty']);
    $emptyRole = (int) $db->lastInsertId();
    $createdRoles[] = $emptyRole;
    $db->prepare("INSERT INTO workspace_members (workspace_id, user_id, role_id, status) VALUES (?, ?, ?, 'active')")
        ->execute([$wid, $deniedExcel, $emptyRole]);
    $createdMembers[] = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at) VALUES (?,?,?,?,\'active\',NOW(),NOW())')
        ->execute([(int) $denied->id, $deniedExcel, $wid, $cid]);
    $createdBindings[] = (int) $db->lastInsertId();
    [$status, , $deniedRaw] = $http($denied, 'GET', '/aibridge/workbench/calendar', ['year' => 1405, 'month' => 10]);
    cal_ok($status === 403, "denied calendar returned $status: $deniedRaw");
    cal_ok(! str_contains($deniedRaw, 'کنترل کارهای سررسید') && ! str_contains($deniedRaw, 'اجاره و حق امتیاز'), 'denied calendar leaked work');

    $unmapped = $makeErp('unmapped', true);
    [$status, , $unmappedRaw] = $http($unmapped, 'GET', '/aibridge/workbench/calendar', ['year' => 1405, 'month' => 10]);
    cal_ok($status === 403, "unmapped calendar returned $status: $unmappedRaw");
    cal_ok(! str_contains($unmappedRaw, 'کنترل کارهای سررسید'), 'unmapped calendar leaked daily work');

    $emptyDate = Jalali::parse('1405/10/01');
    $workDate = Jalali::parse('1405/10/02');
    $monthDate = Jalali::parse('1405/10/03');
    cal_ok($emptyDate === '2026-12-22' && $workDate === '2026-12-23' && $monthDate === '2026-12-24', 'Jalali parse of Dey 1405 drifted');

    $db->prepare("INSERT INTO daily_plans (workspace_id, company_id, plan_date, day_name, work_description, status, created_at, updated_at) VALUES (?,?,?,?,?,'باز',NOW(),NOW())")
        ->execute([$wid, $cid, $workDate, 'چهارشنبه', $tag.' daily company1']);
    $tempDaily = (int) $db->lastInsertId();
    $createdDaily[] = $tempDaily;
    $db->prepare("INSERT INTO daily_plans (workspace_id, company_id, plan_date, day_name, work_description, status, created_at, updated_at) VALUES (?,?,?,?,?,'باز',NOW(),NOW())")
        ->execute([$wid, 3, $workDate, 'چهارشنبه', $tag.' daily company3']);
    $otherDaily = (int) $db->lastInsertId();
    $createdDaily[] = $otherDaily;
    $db->prepare("INSERT INTO daily_plans (workspace_id, company_id, plan_date, day_name, work_description, status, created_at, updated_at) VALUES (?,?,?,?,?,'باز',NOW(),NOW())")
        ->execute([99, $cid, $workDate, 'چهارشنبه', $tag.' daily other workspace']);
    $otherWsDaily = (int) $db->lastInsertId();
    $createdDaily[] = $otherWsDaily;
    $db->prepare("INSERT INTO monthly_plans (workspace_id, company_id, jalali_year, month_name, season, work_type, legal_deadline, status, created_at, updated_at) VALUES (?,?,1405,'دی','زمستان',?,?,'باز',NOW(),NOW())")
        ->execute([$wid, $cid, $tag.' monthly company1', $monthDate]);
    $tempMonthly = (int) $db->lastInsertId();
    $createdMonthly[] = $tempMonthly;
    $db->prepare("INSERT INTO monthly_plans (workspace_id, company_id, jalali_year, month_name, season, work_type, legal_deadline, status, created_at, updated_at) VALUES (?,?,1405,'دی','زمستان',?,?,'باز',NOW(),NOW())")
        ->execute([$wid, 3, $tag.' monthly company3', $monthDate]);
    $otherMonthly = (int) $db->lastInsertId();
    $createdMonthly[] = $otherMonthly;

    cal_ok((string) $db->query('SELECT plan_date FROM daily_plans WHERE id='.$tempDaily)->fetchColumn() === $workDate, 'temp daily date was not stored as canonical Y-m-d');
    cal_ok((string) $db->query('SELECT legal_deadline FROM monthly_plans WHERE id='.$tempMonthly)->fetchColumn() === $monthDate, 'temp monthly deadline was not stored as canonical Y-m-d');
    cal_ok(preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $db->query('SELECT plan_date FROM daily_plans WHERE id=1')->fetchColumn()) === 1, 'seed daily date is not canonical');

    [$status, $cal, $calRaw] = $http($admin, 'GET', '/aibridge/workbench/calendar', ['year' => 1405, 'month' => 10]);
    cal_ok($status === 200 && ! empty($cal['ok']), "admin calendar returned $status: $calRaw");
    cal_ok((int) ($cal['year'] ?? 0) === 1405 && (int) ($cal['month'] ?? 0) === 10, 'calendar year/month are not Jalali');
    $title = (string) ($cal['title'] ?? '');
    cal_ok(str_contains($title, 'دی') && str_contains($title, '1405'), 'calendar title is not Jalali Dey 1405: '.$title);
    cal_ok(! preg_match('/January|December|ژانویه|دسامبر|2026|2027/i', $title), 'calendar title leaked Gregorian month: '.$title);
    cal_ok(count((array) ($cal['days'] ?? [])) === Jalali::monthLength(1405, 10), 'calendar day count is not Dey length');

    foreach ((array) $cal['days'] as $day) {
        $date = (string) ($day['date'] ?? '');
        cal_ok(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1, 'calendar day date is not canonical Y-m-d: '.$date);
        cal_ok(Jalali::fromGregorian($date) === sprintf('1405/10/%02d', (int) $day['day']), 'calendar day date does not match Jalali day '.$day['day']);
        cal_ok(! preg_match('/[۰-۹]/u', $date), 'calendar stored/API date used Persian digits');
    }

    $emptyDay = $dayByDate($cal, $emptyDate);
    cal_ok(is_array($emptyDay) && (array) ($emptyDay['events'] ?? ['x']) === [], 'day without work is not empty');

    $workDay = $dayByDate($cal, $workDate);
    cal_ok(is_array($workDay), 'temp work day missing from calendar');
    $workTitles = array_map(static fn ($e) => (string) ($e['title'] ?? ''), (array) ($workDay['events'] ?? []));
    cal_ok(in_array($tag.' daily company1', $workTitles, true), 'company daily work missing from its day');
    cal_ok(! in_array($tag.' daily company3', $workTitles, true), 'other company daily work leaked onto calendar');
    cal_ok(! in_array($tag.' daily other workspace', $workTitles, true), 'other workspace daily work leaked onto calendar');

    $monthDay = $dayByDate($cal, $monthDate);
    cal_ok(is_array($monthDay), 'temp monthly day missing from calendar');
    $monthTitles = array_map(static fn ($e) => (string) ($e['title'] ?? ''), (array) ($monthDay['events'] ?? []));
    cal_ok(in_array($tag.' monthly company1', $monthTitles, true), 'company monthly deadline missing from its day');
    cal_ok(! in_array($tag.' monthly company3', $monthTitles, true), 'other company monthly deadline leaked onto calendar');

    $seedDay = $dayByDate($cal, '2026-12-28');
    cal_ok(is_array($seedDay), 'seed daily date missing from calendar');
    $seedIds = array_map(static fn ($e) => (int) ($e['id'] ?? 0), array_filter((array) ($seedDay['events'] ?? []), static fn ($e) => ($e['source'] ?? '') === 'daily'));
    cal_ok(in_array(1, $seedIds, true), 'seed daily plan 1 missing from calendar day');
    cal_ok(! in_array(2, $seedIds, true) && ! in_array(2, $eventIds($cal, 'daily'), true), 'other company seed daily plan leaked');

    cal_ok((string) $db->query('SELECT plan_date FROM daily_plans WHERE id=1')->fetchColumn() === '2026-12-28', 'calendar read mutated canonical daily storage');
    cal_ok((string) $db->query('SELECT legal_deadline FROM monthly_plans WHERE id=79')->fetchColumn() === '2026-12-31', 'calendar read mutated canonical monthly storage');

    [$status, $dailyRow, $dailyRaw] = $http($admin, 'GET', '/daily-plans/1');
    cal_ok($status === 200 && (int) ($dailyRow['id'] ?? 0) === 1, "daily click-through row returned $status: $dailyRaw");
    cal_ok((string) ($dailyRow['plan_date'] ?? '') === '2026-12-28', 'daily row storage is not canonical Y-m-d');
    [$status, $monthlyRow, $monthlyRaw] = $http($admin, 'GET', '/monthly-plans/79');
    cal_ok($status === 200 && (int) ($monthlyRow['id'] ?? 0) === 79, "monthly click-through row returned $status: $monthlyRaw");
    [$status, , $forgedRaw] = $http($admin, 'GET', '/daily-plans/2');
    cal_ok(in_array($status, [403, 404], true), "forged other-company daily id returned $status: $forgedRaw");
    cal_ok(! str_contains($forgedRaw, 'مرور لیست کارهای ماهانه'), 'forged other-company daily id leaked the row');
    [$status, , $missingRaw] = $http($admin, 'GET', '/daily-plans/999999');
    cal_ok(in_array($status, [403, 404], true), "missing daily id returned $status: $missingRaw");
    [$status, , $forgedMonthRaw] = $http($admin, 'GET', '/monthly-plans/999999');
    cal_ok(in_array($status, [403, 404], true), "missing monthly id returned $status: $forgedMonthRaw");
    [$status, , $forgedTempRaw] = $http($admin, 'GET', '/daily-plans/'.$otherDaily);
    cal_ok(in_array($status, [403, 404], true), "forged other-company temp daily id returned $status: $forgedTempRaw");
    cal_ok(! str_contains($forgedTempRaw, $tag.' daily company3'), 'forged temp daily id leaked other company work');

    $company3 = $makeErp('company3', true);
    $company3Excel = $makeExcel('company3');
    $adminRole = (int) $db->query('SELECT role_id FROM workspace_members WHERE workspace_id='.(int) $wid.' AND user_id='.(int) $uid)->fetchColumn();
    cal_ok($adminRole > 0, 'admin workspace role missing');
    $db->prepare("INSERT INTO workspace_members (workspace_id, user_id, role_id, status) VALUES (?, ?, ?, 'active')")
        ->execute([$wid, $company3Excel, $adminRole]);
    $createdMembers[] = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at) VALUES (?,?,?,?,\'active\',NOW(),NOW())')
        ->execute([(int) $company3->id, $company3Excel, $wid, 3]);
    $createdBindings[] = (int) $db->lastInsertId();
    [$status, $cal3, $cal3Raw] = $http($company3, 'GET', '/aibridge/workbench/calendar', ['year' => 1405, 'month' => 10]);
    cal_ok($status === 200 && ! empty($cal3['ok']), "company 3 calendar returned $status: $cal3Raw");
    $company3Day = $dayByDate($cal3, $workDate);
    $company3Titles = array_map(static fn ($e) => (string) ($e['title'] ?? ''), (array) ($company3Day['events'] ?? []));
    cal_ok(in_array($tag.' daily company3', $company3Titles, true), 'company 3 calendar missed its daily work');
    cal_ok(! in_array($tag.' daily company1', $company3Titles, true), 'company 3 calendar leaked company 1 daily work');
    cal_ok(in_array(2, $eventIds($cal3, 'daily'), true), 'company 3 calendar missed seed daily plan 2');
    cal_ok(! in_array(1, $eventIds($cal3, 'daily'), true), 'company 3 calendar leaked seed daily plan 1');
    [$status, , $crossRaw] = $http($company3, 'GET', '/daily-plans/1');
    cal_ok(in_array($status, [403, 404], true), "company 3 forged daily plan 1 returned $status: $crossRaw");
    cal_ok(! str_contains($crossRaw, 'کنترل کارهای سررسید'), 'company 3 forged daily plan 1 leaked company 1 row');

    $cleanup();
    $GLOBALS['cal_cleanup'] = null;
    cal_ok((int) $db->query('SELECT COUNT(*) FROM daily_plans WHERE work_description LIKE '.$db->quote($tag.'%'))->fetchColumn() === 0, 'temporary daily plans were not removed');
    cal_ok((int) $db->query('SELECT COUNT(*) FROM monthly_plans WHERE work_type LIKE '.$db->quote($tag.'%'))->fetchColumn() === 0, 'temporary monthly plans were not removed');
    cal_ok((int) $db->query("SELECT COUNT(*) FROM daily_plans WHERE id=1 AND plan_date='2026-12-28'")->fetchColumn() === 1, 'seed daily plan 1 changed');
    cal_ok((int) $db->query("SELECT COUNT(*) FROM daily_plans WHERE id=2 AND company_id=3")->fetchColumn() === 1, 'seed daily plan 2 changed');
    cal_ok((int) $db->query('SELECT COUNT(*) FROM shell_actor_bindings WHERE id=88 AND status=\'active\'')->fetchColumn() === 1, 'mapping 88 changed');
    cal_ok((string) $db->query('SELECT status FROM ai_action_proposals WHERE id=1')->fetchColumn() === 'proposed', 'proposal 1 status changed');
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
        cal_ok($now === $countBefore, $code.' fixture changed');
    }

    echo "JALALI MONTH TITLE: PASS\n";
    echo "EMPTY DAY: PASS\n";
    echo "EVENT ON DAY: PASS\n";
    echo "CANONICAL Y-m-d STORAGE: PASS\n";
    echo "CLICK THROUGH ROW: PASS\n";
    echo "PERMISSIONS FAIL CLOSED: PASS\n";
    echo "COMPANY WORKSPACE SCOPE: PASS\n";
    echo "FORGED IDENTIFIERS REJECTED: PASS\n";
    echo "DASHBOARD REMAINS HOME: PASS\n";
    echo "SEEDS INTACT: PASS\n";
    echo "CLEANUP: PASS\n";
    echo "SHELL WORKBENCH CALENDAR TEST: PASS\n";
    exit(0);
} catch (Throwable $e) {
    cal_fail($e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
}
