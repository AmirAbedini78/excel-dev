<?php
/**
 * P10 — accounting module settings and purchase-by-party report on the ErpSmart shell.
 * Saving voucher_balance_control changes unbalanced voucher posting.
 * Temporary rows are removed and the original setting is restored.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_accounting_settings_report_test.php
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
use Illuminate\Support\Facades\Session;
use Modules\AiBridge\Support\ShellCompanyScope;
use Modules\Core\Support\JalaliDates;
use Modules\Users\Models\User;

function p10_fail(string $msg): void
{
    if (isset($GLOBALS['p10_cleanup']) && is_callable($GLOBALS['p10_cleanup'])) {
        ($GLOBALS['p10_cleanup'])();
        $GLOBALS['p10_cleanup'] = null;
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function p10_ok(bool $ok, string $msg): void
{
    if (! $ok) {
        p10_fail($msg);
    }
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
p10_ok($gateway->available(), 'root kernel mounted');
$gateway->kernel();

$db = pdo();
p10_ok((string) $db->query('SELECT DATABASE()')->fetchColumn() === 'exceldev_sor', 'settings/report test requires exceldev_sor');
p10_ok(class_exists('AccountingSettingsDomain'), 'AccountingSettingsDomain missing');
p10_ok(class_exists('AccountingReportsDomain'), 'AccountingReportsDomain missing');

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
p10_ok($admin !== null, 'super admin missing');

$binding = collect($gateway->bindings((int) $admin->id))->first(fn (array $row): bool => ! empty($row['usable']));
p10_ok(is_array($binding), 'admin usable mapping missing');
$wid = (int) $binding['workspace_id'];
$cid = (int) $binding['company_id'];
$uid = (int) $binding['excel_user_id'];
$permissions = array_values((array) ($binding['permissions'] ?? []));
p10_ok($wid > 0 && $cid > 0 && $uid > 0, 'admin mapping incomplete');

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
    p10_ok($count === 1, (string) $code.' fixture missing before test');
}

$st = $db->prepare('SELECT value_text FROM acc_module_settings WHERE workspace_id=? AND company_id=? AND setting_key=? LIMIT 1');
$st->execute([$wid, $cid, 'voucher_balance_control']);
$originalBalance = $st->fetchColumn();
p10_ok($originalBalance !== false, 'voucher_balance_control row missing for active company');
$originalBalance = (string) $originalBalance;

$otherCompany = (int) $db->query('SELECT id FROM companies WHERE workspace_id='.(int) $wid.' AND id<>'.(int) $cid.' AND active=1 ORDER BY id LIMIT 1')->fetchColumn();
p10_ok($otherCompany > 0, 'second company missing for scope test');

$acc1101 = (int) $db->query("SELECT id FROM acc_accounts WHERE workspace_id=$wid AND company_id=$cid AND code='1101' LIMIT 1")->fetchColumn();
$acc4101 = (int) $db->query("SELECT id FROM acc_accounts WHERE workspace_id=$wid AND company_id=$cid AND code='4101' LIMIT 1")->fetchColumn();
$partyS = (int) $db->query("SELECT id FROM acc_parties WHERE workspace_id=$wid AND company_id=$cid AND code='S-200' LIMIT 1")->fetchColumn();
p10_ok($acc1101 > 0 && $acc4101 > 0 && $partyS > 0, 'company accounts or S-200 missing');

$api = function (User $user, string $method, string $uri, array $data = []) use ($app, $kernel): array {
    $app['auth']->forgetGuards();
    $app['auth']->guard('web')->setUser($user);
    $app['auth']->guard('sanctum')->setUser($user);
    $query = [];
    if (strtoupper($method) === 'GET') {
        $query = $data;
        $data = [];
    }
    $request = Request::create('/api'.$uri, $method, $query, [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ], $data ? json_encode($data) : null);
    $response = $kernel->handle($request);

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: [], (string) $response->getContent()];
};

$tag = 'P10ACC'.strtoupper(bin2hex(random_bytes(3)));
$createdUsers = [];
$createdBindings = [];
$createdVouchers = [];
$createdPurchases = [];
$createdParties = [];
$auditStart = (int) $db->query('SELECT COALESCE(MAX(id),0) FROM audit_logs')->fetchColumn();

$bindScope = static function () use ($wid, $cid, $uid, $admin, $permissions): void {
    InProcessKernel::clearScope();
    InProcessKernel::useScope([
        'workspace_id' => $wid,
        'company_id' => $cid,
        'excel_user_id' => $uid,
        'erpsmart_user_id' => (int) $admin->id,
        'permissions' => $permissions,
    ]);
};

$cleanup = static function () use (
    $db,
    &$createdUsers,
    &$createdBindings,
    &$createdVouchers,
    &$createdPurchases,
    &$createdParties,
    $wid,
    $cid,
    $originalBalance,
    $auditStart,
    $tag
): void {
    try {
        InProcessKernel::clearScope();
    } catch (Throwable) {
    }
    foreach ($createdVouchers as $voucherId) {
        $db->prepare('DELETE FROM acc_voucher_lines WHERE voucher_id=?')->execute([(int) $voucherId]);
        $db->prepare('DELETE FROM acc_vouchers WHERE id=?')->execute([(int) $voucherId]);
    }
    $createdVouchers = [];
    $db->prepare('DELETE l FROM acc_voucher_lines l JOIN acc_vouchers v ON v.id=l.voucher_id WHERE v.voucher_no LIKE ?')->execute([$tag.'%']);
    $db->prepare('DELETE FROM acc_vouchers WHERE voucher_no LIKE ?')->execute([$tag.'%']);
    foreach ($createdPurchases as $docId) {
        $db->prepare('DELETE FROM acc_purchase_docs WHERE id=?')->execute([(int) $docId]);
    }
    $createdPurchases = [];
    $db->prepare('DELETE FROM acc_purchase_docs WHERE document_no LIKE ?')->execute([$tag.'%']);
    foreach ($createdParties as $partyId) {
        $db->prepare('DELETE FROM acc_parties WHERE id=?')->execute([(int) $partyId]);
    }
    $createdParties = [];
    $db->prepare('DELETE FROM acc_parties WHERE code LIKE ?')->execute([$tag.'%']);
    $db->prepare('UPDATE acc_module_settings SET value_text=?, updated_at=NOW() WHERE workspace_id=? AND company_id=? AND setting_key=?')
        ->execute([$originalBalance, $wid, $cid, 'voucher_balance_control']);
    $db->prepare('DELETE FROM audit_logs WHERE id>? AND action=?')->execute([$auditStart, 'acc.settings.update']);
    foreach ($createdBindings as $id) {
        $db->prepare('DELETE FROM shell_actor_bindings WHERE id=?')->execute([(int) $id]);
    }
    $createdBindings = [];
    $schema = (string) DB::connection()->getDatabaseName();
    $prefix = (string) DB::connection()->getTablePrefix();
    $fkRows = DB::select(
        'SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA=? AND REFERENCED_TABLE_NAME=? AND REFERENCED_COLUMN_NAME=?',
        [$schema, $prefix.'users', 'id']
    );
    foreach ($createdUsers as $userId) {
        $db->prepare('DELETE FROM shell_actor_bindings WHERE erpsmart_user_id=?')->execute([(int) $userId]);
        foreach ($fkRows as $fk) {
            $table = (string) $fk->TABLE_NAME;
            $column = (string) $fk->COLUMN_NAME;
            if ($table === $prefix.'users') {
                continue;
            }
            try {
                DB::table(substr($table, strlen($prefix)))->where($column, (int) $userId)->delete();
            } catch (Throwable) {
            }
        }
        User::query()->whereKey($userId)->delete();
    }
    $createdUsers = [];
};
$GLOBALS['p10_cleanup'] = $cleanup;
register_shutdown_function(static function () use ($cleanup): void {
    if (isset($GLOBALS['p10_cleanup']) && is_callable($GLOBALS['p10_cleanup'])) {
        ($GLOBALS['p10_cleanup'])();
        $GLOBALS['p10_cleanup'] = null;
    }
});

$saveBalance = function (string $value) use ($api, $admin, $wid, $cid, $db): void {
    [$status, $body] = $api($admin, 'PUT', '/accounting/settings', [
        'workspace_id' => $wid,
        'company_id' => $cid,
        'settings' => ['voucher_balance_control' => $value],
    ]);
    p10_ok($status === 200 && ! empty($body['ok']), "save voucher_balance_control=$value failed: ".json_encode($body, JSON_UNESCAPED_UNICODE));
    p10_ok(($body['voucher_balance_control'] ?? '') === $value, "saved control is ".($body['voucher_balance_control'] ?? ''));
    $st = $db->prepare('SELECT value_text FROM acc_module_settings WHERE workspace_id=? AND company_id=? AND setting_key=? LIMIT 1');
    $st->execute([$wid, $cid, 'voucher_balance_control']);
    p10_ok((string) $st->fetchColumn() === $value, "acc_module_settings did not store $value");
};

$unbalanced = static function (string $no) use ($acc1101, $acc4101): array {
    return [
        'voucher_no' => $no,
        'voucher_date' => Jalali::todayGregorian(),
        'voucher_type' => 'general',
        'status' => 'draft',
        'description' => $no,
        'lines' => [
            ['account_id' => $acc1101, 'debit' => 100, 'credit' => 0],
            ['account_id' => $acc4101, 'debit' => 0, 'credit' => 40],
        ],
    ];
};

try {
    [$status, $settings] = $api($admin, 'GET', '/accounting/settings', [
        'workspace_id' => $wid,
        'company_id' => $cid,
    ]);
    p10_ok($status === 200 && ! empty($settings['ok']), 'settings read failed: '.json_encode($settings, JSON_UNESCAPED_UNICODE));
    p10_ok((int) ($settings['company_id'] ?? 0) === $cid, 'settings were not scoped to the active company');
    $keys = array_column((array) ($settings['settings'] ?? []), 'setting_key');
    p10_ok(in_array('voucher_balance_control', $keys, true), 'settings omitted voucher_balance_control');
    p10_ok(empty($settings['empty']), 'active company settings reported empty');

    [$status, $noCompany] = $api($admin, 'GET', '/accounting/settings');
    p10_ok($status === 422 && ($noCompany['error'] ?? '') === 'scope_required', 'settings without company stayed open: '.$status);
    p10_ok(preg_match('/\p{Arabic}/u', (string) ($noCompany['message'] ?? '')) === 1, 'settings no-company message is not Persian');

    [$status, $noCompanyReport] = $api($admin, 'GET', '/accounting/purchase-by-party');
    p10_ok($status === 422 && ($noCompanyReport['error'] ?? '') === 'scope_required', 'report without company stayed open: '.$status);
    p10_ok(preg_match('/\p{Arabic}/u', (string) ($noCompanyReport['message'] ?? '')) === 1, 'report no-company message is not Persian');

    [$status, $other] = $api($admin, 'GET', '/accounting/purchase-by-party', [
        'workspace_id' => $wid,
        'company_id' => $otherCompany,
    ]);
    p10_ok(in_array($status, [403, 422], true), "other company report returned $status");
    p10_ok(($other['ok'] ?? true) !== true, 'other company report succeeded');

    $saveBalance('error');
    $bindScope();
    $rejected = false;
    try {
        VoucherDomain::save($wid, $cid, $uid, $unbalanced($tag.'-ERR'));
    } catch (Throwable $e) {
        $rejected = str_contains($e->getMessage(), 'بالانس نیست');
        p10_ok($rejected, 'error control rejected with unexpected message: '.$e->getMessage());
    }
    p10_ok($rejected, 'unbalanced voucher was accepted while voucher_balance_control=error');
    p10_ok((int) $db->query("SELECT COUNT(*) FROM acc_vouchers WHERE voucher_no=".$db->quote($tag.'-ERR'))->fetchColumn() === 0, 'error control stored an unbalanced voucher');

    $saveBalance('none');
    $bindScope();
    $savedNone = VoucherDomain::save($wid, $cid, $uid, $unbalanced($tag.'-NONE'));
    $noneId = (int) ($savedNone['id'] ?? 0);
    p10_ok($noneId > 0, 'none control did not allow unbalanced save');
    $createdVouchers[] = $noneId;
    $postedNone = VoucherDomain::postDraft($wid, $cid, $uid, $noneId);
    p10_ok(($postedNone['status'] ?? '') === 'final', 'none control did not allow unbalanced posting');

    $saveBalance('warn');
    $bindScope();
    $savedWarn = VoucherDomain::save($wid, $cid, $uid, $unbalanced($tag.'-WARN'));
    $warnId = (int) ($savedWarn['id'] ?? 0);
    p10_ok($warnId > 0, 'warn control did not allow unbalanced save');
    $createdVouchers[] = $warnId;
    $postedWarn = VoucherDomain::postDraft($wid, $cid, $uid, $warnId);
    p10_ok(($postedWarn['status'] ?? '') === 'final', 'warn control did not allow unbalanced posting');

    $saveBalance('none');
    $bindScope();
    $savedPost = VoucherDomain::save($wid, $cid, $uid, $unbalanced($tag.'-POST'));
    $postId = (int) ($savedPost['id'] ?? 0);
    p10_ok($postId > 0, 'could not create unbalanced draft for posting switch');
    $createdVouchers[] = $postId;
    $saveBalance('error');
    $bindScope();
    $postRejected = false;
    try {
        VoucherDomain::postDraft($wid, $cid, $uid, $postId);
    } catch (Throwable $e) {
        $postRejected = str_contains($e->getMessage(), 'بالانس نیست');
        p10_ok($postRejected, 'error control posting rejected with unexpected message: '.$e->getMessage());
    }
    p10_ok($postRejected, 'unbalanced posting succeeded after switching control to error');
    $stStatus = $db->prepare('SELECT status FROM acc_vouchers WHERE id=?');
    $stStatus->execute([$postId]);
    p10_ok((string) $stStatus->fetchColumn() === 'draft', 'rejected unbalanced post changed voucher status');

    [$status, $bad] = $api($admin, 'PUT', '/accounting/settings', [
        'workspace_id' => $wid,
        'company_id' => $cid,
        'settings' => ['voucher_balance_control' => 'maybe'],
    ]);
    p10_ok($status === 422, "invalid balance control returned $status");
    $st = $db->prepare('SELECT value_text FROM acc_module_settings WHERE workspace_id=? AND company_id=? AND setting_key=? LIMIT 1');
    $st->execute([$wid, $cid, 'voucher_balance_control']);
    p10_ok((string) $st->fetchColumn() === 'error', 'invalid save changed voucher_balance_control');

    $db->prepare('INSERT INTO acc_purchase_docs (workspace_id,company_id,doc_type,document_no,document_date,party_id,net_total,workflow_status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,NOW(),NOW())')
        ->execute([$wid, $cid, 'invoice', $tag.'-P1', Jalali::todayGregorian(), $partyS, 1500, 'draft']);
    $createdPurchases[] = (int) $db->lastInsertId();

    $db->prepare('INSERT INTO acc_parties (workspace_id,company_id,code,name,party_type,active,created_at,updated_at) VALUES (?,?,?,?,?,1,NOW(),NOW())')
        ->execute([$wid, $otherCompany, $tag.'-OP', $tag.' طرف شرکت دیگر', 'supplier']);
    $otherParty = (int) $db->lastInsertId();
    $createdParties[] = $otherParty;
    $db->prepare('INSERT INTO acc_purchase_docs (workspace_id,company_id,doc_type,document_no,document_date,party_id,net_total,workflow_status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,NOW(),NOW())')
        ->execute([$wid, $otherCompany, 'invoice', $tag.'-P2', Jalali::todayGregorian(), $otherParty, 9900, 'draft']);
    $createdPurchases[] = (int) $db->lastInsertId();

    [$status, $report, $raw] = $api($admin, 'GET', '/accounting/purchase-by-party', [
        'workspace_id' => $wid,
        'company_id' => $cid,
    ]);
    p10_ok($status === 200 && ! empty($report['ok']), 'purchase report failed: '.json_encode($report, JSON_UNESCAPED_UNICODE));
    p10_ok((int) ($report['company_id'] ?? 0) === $cid, 'purchase report company_id mismatch');
    p10_ok(! str_contains($raw, $tag.' طرف شرکت دیگر'), 'purchase report leaked the other company party');
    p10_ok(! str_contains($raw, $tag.'-P2'), 'purchase report leaked the other company document');
    $names = array_column((array) ($report['rows'] ?? []), 'name');
    p10_ok(count(array_filter((array) ($report['rows'] ?? []), fn ($row) => (int) ($row['party_id'] ?? 0) === $partyS)) === 1, 'purchase report omitted S-200');
    $sRow = null;
    foreach ((array) ($report['rows'] ?? []) as $row) {
        if ((int) ($row['party_id'] ?? 0) === $partyS) {
            $sRow = $row;
            break;
        }
    }
    p10_ok(is_array($sRow), 'purchase report missing S-200 row');
    p10_ok((float) ($sRow['total'] ?? 0) >= 1500, 'purchase report total did not include the tagged company document');

    [$status, $emptyOther] = $api($admin, 'GET', '/accounting/settings', [
        'workspace_id' => $wid,
        'company_id' => $otherCompany,
    ]);
    p10_ok(in_array($status, [403, 422], true), "settings for unbound company returned $status");

    $unmapped = User::query()->create([
        'name' => $tag.' unmapped',
        'email' => strtolower($tag).'.unmapped@example.test',
        'password' => bcrypt('P10Test!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => true,
        'access_api' => true,
    ]);
    $createdUsers[] = (int) $unmapped->id;
    [$status, $unmapSettings, $unmapRaw] = $api($unmapped, 'GET', '/accounting/settings', [
        'workspace_id' => $wid,
        'company_id' => $cid,
    ]);
    p10_ok($status === 403 && ($unmapSettings['error'] ?? '') === 'scope_unmapped', 'unmapped settings error '.($unmapSettings['error'] ?? (string) $status));
    p10_ok(! str_contains($unmapRaw, 'voucher_balance_control'), 'unmapped settings leaked voucher_balance_control');
    [$status, $unmapReport] = $api($unmapped, 'GET', '/accounting/purchase-by-party', [
        'workspace_id' => $wid,
        'company_id' => $cid,
    ]);
    p10_ok($status === 403 && ($unmapReport['error'] ?? '') === 'scope_unmapped', 'unmapped report error '.($unmapReport['error'] ?? (string) $status));

    $denied = User::query()->create([
        'name' => $tag.' denied',
        'email' => strtolower($tag).'.denied@example.test',
        'password' => bcrypt('P10Test!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => false,
        'access_api' => true,
    ]);
    $createdUsers[] = (int) $denied->id;
    $db->prepare('INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at) VALUES (?,?,?,?,?,NOW(),NOW())')
        ->execute([(int) $denied->id, $uid, $wid, $cid, 'active']);
    $createdBindings[] = (int) $db->lastInsertId();
    [$status, $denySave] = $api($denied, 'PUT', '/accounting/settings', [
        'workspace_id' => $wid,
        'company_id' => $cid,
        'settings' => ['voucher_balance_control' => 'none'],
    ]);
    p10_ok($status === 403 && ($denySave['error'] ?? '') === 'erpsmart_permission_denied', 'missing save permission error '.($denySave['error'] ?? (string) $status));
    $st->execute([$wid, $cid, 'voucher_balance_control']);
    p10_ok((string) $st->fetchColumn() === 'error', 'denied save changed voucher_balance_control');
    [$status, $denyReport] = $api($denied, 'GET', '/accounting/purchase-by-party', [
        'workspace_id' => $wid,
        'company_id' => $cid,
    ]);
    p10_ok($status === 403 && ($denyReport['error'] ?? '') === 'erpsmart_permission_denied', 'missing report permission error '.($denyReport['error'] ?? (string) $status));

    app()->setLocale('fa_IR');
    JalaliDates::boot();
    $tehranToday = Jalali::todayGregorian();
    p10_ok(preg_match('/^\d{4}-\d{2}-\d{2}$/', $tehranToday) === 1, 'Tehran as-of date is not canonical Y-m-d');
    $jalaliAsOf = (string) JalaliDates::display($tehranToday);
    p10_ok($jalaliAsOf !== '' && $jalaliAsOf !== $tehranToday, 'Jalali display helper did not convert the as-of date');
    p10_ok(preg_match('/[۰-۹]/u', $jalaliAsOf) === 1, 'Jalali as-of display is missing Persian digits');

    $bindScope();
    $trialPayload = $gateway->read('trial_balance', [], [
        'erpsmart_user_id' => (int) $admin->id,
        'workspace_id' => $wid,
        'company_id' => $cid,
        'excel_user_id' => $uid,
        'permissions' => $permissions,
    ]);
    $trialRows = (array) ($trialPayload['result'] ?? []);
    p10_ok($trialRows !== [], 'trial_balance payload was empty for mapped company');
    $trialCodes = [];
    foreach ($trialRows as $trialRow) {
        p10_ok(is_array($trialRow), 'trial_balance row is not an array');
        p10_ok(($trialRow['as_of_date'] ?? '') === $tehranToday, 'trial_balance row as_of_date is not Tehran today');
        p10_ok(preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($trialRow['as_of_date'] ?? '')) === 1, 'trial_balance as_of_date is not canonical');
        $trialCodes[] = (string) ($trialRow['code'] ?? '');
    }
    p10_ok(in_array('1101', $trialCodes, true) && in_array('4101', $trialCodes, true), 'trial_balance payload omitted 1101 or 4101');

    [$status, $noCompanyTrial] = $api($admin, 'GET', '/aibridge/operations/trial-balance');
    p10_ok($status === 422 && ($noCompanyTrial['error'] ?? '') === 'scope_required', 'trial balance without company stayed open: '.$status);

    $app['auth']->forgetGuards();
    $app['auth']->guard('web')->setUser($admin);
    $app['auth']->guard('sanctum')->setUser($admin);
    Session::put(ShellCompanyScope::SESSION_WORKSPACE, $wid);
    Session::put(ShellCompanyScope::SESSION_COMPANY, $cid);
    request()->attributes->remove('shell.scope.memo');

    [$status, $trialTable, $trialTableRaw] = $api($admin, 'GET', '/trial-balance-lines/table', [
        'per_page' => 100,
    ]);
    p10_ok($status === 200, "trial-balance table returned $status");
    $tableRows = [];
    if (isset($trialTable['data']) && is_array($trialTable['data']) && array_is_list($trialTable['data'])) {
        $tableRows = $trialTable['data'];
    } elseif (isset($trialTable['data']['data']) && is_array($trialTable['data']['data'])) {
        $tableRows = $trialTable['data']['data'];
    }
    p10_ok($tableRows !== [], 'trial-balance table had no rows: '.$trialTableRaw);
    $tableCodes = [];
    $tableIds = [];
    foreach ($tableRows as $tableRow) {
        p10_ok(is_array($tableRow), 'trial-balance table row is not an array');
        $tableCodes[] = (string) ($tableRow['code'] ?? '');
        $tableIds[] = (int) ($tableRow['id'] ?? 0);
        $asOf = (string) ($tableRow['as_of_date'] ?? '');
        p10_ok($asOf === $tehranToday, 'trial-balance table as_of_date is not Tehran today: '.$asOf);
        p10_ok(preg_match('/^\d{4}-\d{2}-\d{2}$/', $asOf) === 1, 'trial-balance table stored a non-canonical date');
    }
    p10_ok(in_array('1101', $tableCodes, true) && in_array('4101', $tableCodes, true), 'trial-balance table omitted 1101 or 4101');
    foreach ($tableIds as $tableId) {
        if ($tableId < 1) {
            continue;
        }
        $owned = (int) $db->query('SELECT COUNT(*) FROM acc_accounts WHERE id='.(int) $tableId.' AND workspace_id='.(int) $wid.' AND company_id='.(int) $cid)->fetchColumn();
        p10_ok($owned === 1, 'trial-balance table leaked account '.$tableId.' outside the active company');
    }

    $resource = Modules\Core\Facades\Innoclapps::resourceByName('trial-balance-lines');
    p10_ok($resource !== null, 'trial-balance-lines resource missing');
    $fieldRequest = app(Modules\Core\Http\Requests\ResourceRequest::class);
    $fieldNames = [];
    $asOfField = null;
    foreach ($resource->fields($fieldRequest) as $field) {
        $fieldNames[] = (string) $field->attribute;
        if ((string) $field->attribute === 'as_of_date') {
            $asOfField = $field;
        }
    }
    p10_ok(in_array('as_of_date', $fieldNames, true), 'trial-balance resource fields omitted as_of_date');
    p10_ok($asOfField !== null, 'as_of_date field missing');
    p10_ok((string) $asOfField->label === 'تا تاریخ', 'as_of_date label is not Persian as-of');

    [$status, $line1101] = $api($admin, 'GET', '/trial-balance-lines/'.$acc1101);
    p10_ok($status === 200, "trial-balance detail returned $status");
    p10_ok((string) ($line1101['as_of_date'] ?? '') === $tehranToday, 'trial-balance detail as_of_date mismatch');
    p10_ok((string) ($line1101['code'] ?? '') === '1101', 'trial-balance detail was not 1101');

    [$status, $otherTrial] = $api($admin, 'GET', '/aibridge/operations/trial-balance', [
        'workspace_id' => $wid,
        'company_id' => $otherCompany,
    ]);
    p10_ok(in_array($status, [403, 422], true), "other company trial balance returned $status");
    p10_ok(($otherTrial['ok'] ?? true) !== true, 'other company trial balance succeeded');

    $otherMapped = User::query()->create([
        'name' => $tag.' otherco',
        'email' => strtolower($tag).'.otherco@example.test',
        'password' => bcrypt('P10Test!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => true,
        'access_api' => true,
    ]);
    $createdUsers[] = (int) $otherMapped->id;
    $db->prepare('INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at) VALUES (?,?,?,?,?,NOW(),NOW())')
        ->execute([(int) $otherMapped->id, $uid, $wid, $otherCompany, 'active']);
    $createdBindings[] = (int) $db->lastInsertId();
    [$status, $otherTable, $otherTableRaw] = $api($otherMapped, 'GET', '/trial-balance-lines/table', [
        'per_page' => 100,
    ]);
    p10_ok(in_array($status, [200, 403], true), "other company trial-balance table returned $status");
    p10_ok(! str_contains($otherTableRaw, '"id":'.$acc1101) && ! str_contains($otherTableRaw, '"id": '.$acc1101), 'other company trial-balance table leaked company 1 account 1101');
    p10_ok(! str_contains($otherTableRaw, '"id":'.$acc4101) && ! str_contains($otherTableRaw, '"id": '.$acc4101), 'other company trial-balance table leaked company 1 account 4101');

    $twoScope = User::query()->create([
        'name' => $tag.' noscope',
        'email' => strtolower($tag).'.noscope@example.test',
        'password' => bcrypt('P10Test!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => true,
        'access_api' => true,
    ]);
    $createdUsers[] = (int) $twoScope->id;
    $db->prepare('INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at) VALUES (?,?,?,?,?,NOW(),NOW())')
        ->execute([(int) $twoScope->id, $uid, $wid, $cid, 'active']);
    $createdBindings[] = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at) VALUES (?,?,?,?,?,NOW(),NOW())')
        ->execute([(int) $twoScope->id, $uid, $wid, $otherCompany, 'active']);
    $createdBindings[] = (int) $db->lastInsertId();
    Session::flush();
    request()->attributes->remove('shell.scope.memo');
    [$status, $noCompanyCaps, $noCompanyCapsRaw] = $api($twoScope, 'GET', '/aibridge/sor/trial-balance-lines/capabilities');
    p10_ok($status === 200, "trial-balance capabilities without company returned $status");
    p10_ok(($noCompanyCaps['view'] ?? true) === false, 'trial-balance stayed open without company');
    p10_ok(($noCompanyCaps['denial'] ?? '') === 'scope_required', 'trial-balance no-company denial '.($noCompanyCaps['denial'] ?? ''));
    p10_ok(($noCompanyCaps['message'] ?? '') === 'برای دیدن رکوردها یک شرکت نگاشت‌شده انتخاب کنید.', 'trial-balance no-company message changed: '.($noCompanyCaps['message'] ?? $noCompanyCapsRaw));
    [$status, $noCompanyTable, $noCompanyTableRaw] = $api($twoScope, 'GET', '/trial-balance-lines/table');
    p10_ok(in_array($status, [200, 403], true), "trial-balance table without company returned $status");
    p10_ok(! str_contains($noCompanyTableRaw, '1101') && ! str_contains($noCompanyTableRaw, '4101'), 'trial-balance table without company leaked fixture accounts');

    [$status, $denyTrialCaps] = $api($denied, 'GET', '/aibridge/sor/trial-balance-lines/capabilities');
    p10_ok(($denyTrialCaps['view'] ?? true) === false, 'denied user could view trial balance');
    p10_ok(($denyTrialCaps['denial'] ?? '') === 'erpsmart_permission_denied', 'missing trial-balance permission error '.($denyTrialCaps['denial'] ?? (string) $status));
    [$status, , $denyTrialRaw] = $api($denied, 'GET', '/trial-balance-lines/table');
    p10_ok(in_array($status, [200, 403], true), "denied trial-balance table returned $status");
    p10_ok(! str_contains($denyTrialRaw, '1101') && ! str_contains($denyTrialRaw, '4101'), 'denied trial-balance table leaked fixture accounts');

    $cleanup();
    $GLOBALS['p10_cleanup'] = null;

    $st->execute([$wid, $cid, 'voucher_balance_control']);
    p10_ok((string) $st->fetchColumn() === $originalBalance, 'original voucher_balance_control was not restored');
    p10_ok((int) $db->query("SELECT COUNT(*) FROM acc_vouchers WHERE voucher_no LIKE ".$db->quote($tag.'%'))->fetchColumn() === 0, 'temporary vouchers remain');
    p10_ok((int) $db->query("SELECT COUNT(*) FROM acc_purchase_docs WHERE document_no LIKE ".$db->quote($tag.'%'))->fetchColumn() === 0, 'temporary purchase docs remain');
    p10_ok((int) $db->query("SELECT COUNT(*) FROM acc_parties WHERE code LIKE ".$db->quote($tag.'%'))->fetchColumn() === 0, 'temporary parties remain');
    foreach ($fixtureCounts as $code => $count) {
        $code = (string) $code;
        $now = match ($code) {
            'C-100', 'S-200' => (int) $db->query("SELECT COUNT(*) FROM acc_parties WHERE code=".$db->quote($code))->fetchColumn(),
            'SKU-1' => (int) $db->query("SELECT COUNT(*) FROM acc_items WHERE code='SKU-1'")->fetchColumn(),
            'WH-1' => (int) $db->query("SELECT COUNT(*) FROM acc_warehouses WHERE code='WH-1'")->fetchColumn(),
            'INV-1' => (int) $db->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn(),
            'BNK-1' => (int) $db->query("SELECT COUNT(*) FROM acc_cash_accounts WHERE code='BNK-1'")->fetchColumn(),
            'CHK-100' => (int) $db->query("SELECT COUNT(*) FROM acc_checks WHERE check_no='CHK-100'")->fetchColumn(),
            default => (int) $db->query("SELECT COUNT(*) FROM acc_accounts WHERE code=".$db->quote($code))->fetchColumn(),
        };
        p10_ok($now === $count, $code.' fixture count changed');
    }

    echo "P10 accounting settings and purchase-by-party PASS\n";
    echo "voucher_balance_control original=$originalBalance restored\n";
    echo "error rejects unbalanced save/post; none and warn allow as VoucherDomain does\n";
    echo "R04 trial-balance as-of {$tehranToday} Jalali {$jalaliAsOf} PASS\n";
} catch (Throwable $e) {
    p10_fail($e->getMessage());
}
