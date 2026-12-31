<?php
/**
 * P13 — workbench company create and treasury confirm separate from ledger post.
 * Confirm must not write GL/cash. Posting remains a later proposal execute.
 * Temporary fixtures are removed. Seed fixtures stay.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_company_treasury_confirm_test.php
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
use Spatie\Permission\Models\Permission;

function p13_fail(string $msg): void
{
    if (isset($GLOBALS['p13_cleanup']) && is_callable($GLOBALS['p13_cleanup'])) {
        ($GLOBALS['p13_cleanup'])();
        $GLOBALS['p13_cleanup'] = null;
    }
    if (class_exists('InProcessKernel', false)) {
        InProcessKernel::clearScope();
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function p13_check(bool $ok, string $msg): void
{
    if (! $ok) {
        p13_fail($msg);
    }
}

function p13_expect(string $needle, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (! str_contains($e->getMessage(), $needle)) {
            p13_fail("expected '$needle' got ".$e->getMessage());
        }

        return;
    }
    p13_fail("expected failure containing '$needle'");
}

p13_check(SorForms::boot(), 'root kernel unavailable');
$db = pdo();
if ((string) $db->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    p13_fail('company/treasury confirm test requires the exceldev_sor database');
}

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
p13_check($admin !== null, 'super admin missing');

$binding = collect(app(Modules\AiBridge\Services\RootAppGateway::class)->bindings((int) $admin->id))->firstWhere('usable', true);
p13_check(is_array($binding), 'admin mapping missing');
$wid = (int) $binding['workspace_id'];
$cid = (int) $binding['company_id'];
$uid = (int) $binding['excel_user_id'];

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
    p13_check($count === 1, $code.' fixture missing before test');
}

$api = function (User $user, string $method, string $uri, array $data = []) use ($app, $kernel): array {
    $app['auth']->forgetGuards();
    $app['auth']->guard('web')->setUser($user);
    $app['auth']->guard('sanctum')->setUser($user);
    $server = [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        'CONTENT_TYPE' => 'application/json',
    ];
    $request = Request::create('/api'.$uri, $method, [], [], [], $server, $data ? json_encode($data) : null);
    $response = $kernel->handle($request);

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: [], (string) $response->getContent()];
};

$tag = 'P13CF'.strtoupper(bin2hex(random_bytes(3)));
$createdErp = [];
$createdExcel = [];
$createdRoles = [];
$createdMembers = [];
$createdBindings = [];
$workCompanyId = 0;
$treasuryCompanyId = 0;
$checkerExcelId = 0;
$viewerExcelId = 0;

$cleanupCompany = static function (int $companyId) use ($db): void {
    if ($companyId < 1) {
        return;
    }
    $db->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ($db->query("SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND COLUMN_NAME='company_id'")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        if ($table === 'companies') {
            continue;
        }
        $db->exec('DELETE FROM `'.$table.'` WHERE company_id='.(int) $companyId);
    }
    foreach (['acc_voucher_lines' => ['acc_vouchers', 'voucher_id']] as $child => [$parent, $fk]) {
        $db->exec("DELETE c FROM `$child` c LEFT JOIN `$parent` p ON p.id=c.$fk WHERE p.id IS NULL AND c.workspace_id=1");
    }
    $db->prepare('DELETE FROM companies WHERE id=?')->execute([$companyId]);
    $db->exec('SET FOREIGN_KEY_CHECKS=1');
};

$cleanup = static function () use (
    $db,
    &$createdErp,
    &$createdExcel,
    &$createdRoles,
    &$createdMembers,
    &$createdBindings,
    &$workCompanyId,
    &$treasuryCompanyId,
    $cleanupCompany,
    $tag
): void {
    $cleanupCompany((int) $workCompanyId);
    $cleanupCompany((int) $treasuryCompanyId);
    $db->prepare('DELETE FROM companies WHERE name LIKE ?')->execute([$tag.'%']);
    $db->prepare('DELETE FROM shell_form_writes WHERE idempotency_key LIKE ?')->execute([$tag.'%']);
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
};
$GLOBALS['p13_cleanup'] = $cleanup;

try {
    p13_check(SorForms::permission(['workbench', 'companies'], 'create') === 'companies.create', 'companies create permission not enabled');
    p13_check(WorkbenchDomain::spec('companies')['create'] === 'companies.create', 'WorkbenchDomain companies create still closed');
    p13_check(Permission::query()->where('name', 'companies.create')->exists(), 'Spatie permission companies.create missing');

    [$status, $caps, $capsRaw] = $api($admin, 'GET', '/aibridge/sor/work-companies/capabilities');
    p13_check($status === 200 && ! empty($caps['create']), 'work-companies create capability missing: '.$capsRaw);

    [$status, $empty, $emptyRaw] = $api($admin, 'POST', '/work-companies', [
        'name' => '',
        'idempotency_key' => $tag.'-empty',
    ]);
    p13_check(in_array($status, [422, 403], true), "empty company name returned $status: $emptyRaw");
    $emptyMessage = (string) ($empty['message'] ?? ($empty['errors']['name'][0] ?? ''));
    p13_check(str_contains($emptyMessage, 'الزامی') || str_contains($emptyMessage, 'نام شرکت'), 'empty company name was not Persian: '.$emptyRaw);

    [$status, $created, $createdRaw] = $api($admin, 'POST', '/work-companies', [
        'name' => $tag.' شرکت',
        'company_type' => 'بازرگانی',
        'legal_personality' => 'حقوقی',
        'national_id' => '1010'.$tag,
        'economic_code' => '4111'.$tag,
        'registration_number' => 'R-'.$tag,
        'phone' => '02100000000',
        'ceo_name' => 'مدیر '.$tag,
        'idempotency_key' => $tag.'-co',
    ]);
    p13_check($status < 300 && ! empty($created['id']), 'company create failed: '.$createdRaw);
    $workCompanyId = (int) $created['id'];
    $stored = $db->prepare('SELECT workspace_id, name, national_id, active FROM companies WHERE id=?');
    $stored->execute([$workCompanyId]);
    $row = $stored->fetch();
    p13_check($row && (int) $row['workspace_id'] === $wid, 'created company stored outside workspace');
    p13_check((string) $row['name'] === $tag.' شرکت' && (int) $row['active'] === 1, 'created company identity mismatch');
    p13_check((int) $db->query('SELECT COUNT(*) FROM acc_units WHERE company_id='.(int) $workCompanyId)->fetchColumn() === 0, 'company create seeded accounting units');
    p13_check((int) $db->query('SELECT COUNT(*) FROM companies WHERE id='.(int) $workCompanyId.' AND id='.(int) $cid)->fetchColumn() === 0, 'create reused the mapped company id');

    [$status, $shown, $shownRaw] = $api($admin, 'GET', '/work-companies/'.$workCompanyId);
    p13_check($status === 200 && (int) ($shown['id'] ?? 0) === $workCompanyId, 'created company was not readable in workspace: '.$shownRaw);
    [$status, $list, $listRaw] = $api($admin, 'GET', '/work-companies');
    $listed = false;
    foreach ((array) ($list['data'] ?? []) as $item) {
        if ((int) ($item['id'] ?? 0) === $workCompanyId) {
            $listed = true;
            break;
        }
    }
    p13_check($status === 200 && $listed, 'created company missing from workspace list: '.$listRaw);

    $viewer = User::query()->create([
        'name' => $tag.' viewer',
        'email' => strtolower($tag).'.viewer@example.test',
        'password' => bcrypt('P13Test!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => false,
        'access_api' => true,
    ]);
    $createdErp[] = (int) $viewer->id;
    foreach (['companies.view'] as $perm) {
        p13_check(Permission::query()->where('name', $perm)->exists(), 'Spatie permission missing: '.$perm);
        $viewer->givePermissionTo($perm);
    }
    $db->prepare('INSERT INTO workspace_roles (workspace_id, name, role_key) VALUES (?, ?, ?)')
        ->execute([$wid, $tag.' view', strtolower($tag).'_view']);
    $roleId = (int) $db->lastInsertId();
    $createdRoles[] = $roleId;
    $db->prepare("INSERT INTO workspace_role_permissions (role_id, permission_id)
        SELECT ?, id FROM workspace_permissions WHERE permission_key IN ('companies.view')")
        ->execute([$roleId]);
    $db->prepare("INSERT INTO users (name, email, status, password_hash, is_platform_admin, role) VALUES (?,?, 'active', ?, 0, 'viewer')")
        ->execute([$tag.' excel', strtolower($tag).'@excel.test', password_hash('x', PASSWORD_BCRYPT)]);
    $viewerExcelId = (int) $db->lastInsertId();
    $createdExcel[] = $viewerExcelId;
    $db->prepare("INSERT INTO workspace_members (workspace_id, user_id, role_id, status) VALUES (?, ?, ?, 'active')")
        ->execute([$wid, $viewerExcelId, $roleId]);
    $createdMembers[] = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at) VALUES (?,?,?,?,\'active\',NOW(),NOW())')
        ->execute([(int) $viewer->id, $viewerExcelId, $wid, $cid]);
    $createdBindings[] = (int) $db->lastInsertId();

    $beforeCompanies = (int) $db->query('SELECT COUNT(*) FROM companies')->fetchColumn();
    [$status] = $api($viewer, 'POST', '/work-companies', [
        'name' => $tag.' denied',
        'idempotency_key' => $tag.'-deny',
    ]);
    p13_check(in_array($status, [403, 422], true), "viewer company create returned $status");
    p13_check((int) $db->query('SELECT COUNT(*) FROM companies')->fetchColumn() === $beforeCompanies, 'viewer created a company');

    $unmapped = User::query()->create([
        'name' => $tag.' unmapped',
        'email' => strtolower($tag).'.unmapped@example.test',
        'password' => bcrypt('P13Test!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => true,
        'access_api' => true,
    ]);
    $createdErp[] = (int) $unmapped->id;
    [$status] = $api($unmapped, 'POST', '/work-companies', [
        'name' => $tag.' unmapped',
        'idempotency_key' => $tag.'-unmap',
    ]);
    p13_check(in_array($status, [403, 422], true), "unmapped company create returned $status");
    p13_check((int) $db->query('SELECT COUNT(*) FROM companies')->fetchColumn() === $beforeCompanies, 'unmapped user created a company');

    $db->prepare("INSERT INTO companies (name, workspace_id, active, company_type, created_at, updated_at) VALUES (?,?,1,'بازرگانی',NOW(),NOW())")
        ->execute([$tag.' خزانه', $wid]);
    $treasuryCompanyId = (int) $db->lastInsertId();
    AccountingSchema::seedCompany($wid, $treasuryCompanyId);
    $db->prepare("INSERT INTO acc_parties (workspace_id,company_id,code,name,party_type,active,credit_limit,created_at,updated_at) VALUES (?,?, 'C-P13', ?, 'customer', 1, 0, NOW(), NOW())")
        ->execute([$wid, $treasuryCompanyId, $tag.' مشتری']);
    $customer = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO acc_parties (workspace_id,company_id,code,name,party_type,active,credit_limit,created_at,updated_at) VALUES (?,?, 'S-P13', ?, 'supplier', 1, 0, NOW(), NOW())")
        ->execute([$wid, $treasuryCompanyId, $tag.' تأمین']);
    $supplier = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO acc_cash_accounts (workspace_id,company_id,account_kind,code,name,opening_balance,active,created_at,updated_at) VALUES (?,?, 'cash', 'CASH-P13', ?, 0, 1, NOW(), NOW())")
        ->execute([$wid, $treasuryCompanyId, $tag.' صندوق']);
    $cash = (int) $db->lastInsertId();

    $adminRole = (int) $db->query('SELECT role_id FROM workspace_members WHERE workspace_id='.(int) $wid.' AND user_id='.(int) $uid)->fetchColumn();
    $db->prepare("INSERT INTO users (name,email,status,is_platform_admin,role,created_at,updated_at) VALUES (?,?, 'active',0,'accountant',NOW(),NOW())")
        ->execute([$tag.' checker', strtolower($tag).'.checker@example.test']);
    $checkerExcelId = (int) $db->lastInsertId();
    $createdExcel[] = $checkerExcelId;
    $db->prepare("INSERT INTO workspace_members (workspace_id,user_id,role_id,status) VALUES (?,?,?,'active')")
        ->execute([$wid, $checkerExcelId, $adminRole]);
    $createdMembers[] = (int) $db->lastInsertId();

    $permissions = static fn (int $userId): array => array_column($db->query("SELECT p.permission_key FROM workspace_members m JOIN workspace_role_permissions rp ON rp.role_id=m.role_id JOIN workspace_permissions p ON p.id=rp.permission_id WHERE m.workspace_id=$wid AND m.user_id=$userId")->fetchAll(), 'permission_key');
    $scope = static fn (int $userId, int $company): array => [
        'workspace_id' => $wid,
        'company_id' => $company,
        'excel_user_id' => $userId,
        'erpsmart_user_id' => (int) $admin->id,
        'permissions' => $permissions($userId),
    ];
    $maker = $scope($uid, $treasuryCompanyId);
    $checker = $scope($checkerExcelId, $treasuryCompanyId);
    $viewerScope = $scope($viewerExcelId, $treasuryCompanyId);
    $count = static fn (string $sql): int => (int) $db->query($sql)->fetchColumn();
    $cashMoves = static fn (): int => $count("SELECT COUNT(*) FROM acc_cash_transactions WHERE company_id=$treasuryCompanyId");
    $vouchers = static fn (): int => $count("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$treasuryCompanyId");

    InProcessKernel::useScope($maker);
    $db->prepare("INSERT INTO acc_accounts (workspace_id,company_id,code,name,account_type,nature,allow_posting,active,created_at,updated_at) VALUES
        (?,?, '1101','دریافتنی','asset','debit',1,1,NOW(),NOW()),
        (?,?, '1102','نقد','asset','debit',1,1,NOW(),NOW()),
        (?,?, '2101','پرداختنی','liability','credit',1,1,NOW(),NOW()),
        (?,?, '4101','درآمد','income','credit',1,1,NOW(),NOW()),
        (?,?, '5101','خرید','expense','debit',1,1,NOW(),NOW())")
        ->execute([$wid, $treasuryCompanyId, $wid, $treasuryCompanyId, $wid, $treasuryCompanyId, $wid, $treasuryCompanyId, $wid, $treasuryCompanyId]);
    $acc = static fn (string $code): int => (int) $db->query('SELECT id FROM acc_accounts WHERE company_id='.(int) $treasuryCompanyId.' AND code='.$db->quote($code))->fetchColumn();
    AccountingPostingDomain::setCompanyMap($wid, $treasuryCompanyId, $uid, ['receivable_account_id' => $acc('1101'), 'revenue_account_id' => $acc('4101')]);
    ApPostingDomain::setCompanyMap($wid, $treasuryCompanyId, $uid, ['payable_account_id' => $acc('2101'), 'purchase_account_id' => $acc('5101')]);
    ArSettlementDomain::setCashAccountGl($wid, $treasuryCompanyId, $uid, $cash, $acc('1102'));

    $receipt = ShellFormDomain::save('draft', 'ar_receipt', $wid, $treasuryCompanyId, $uid, [
        'party_id' => $customer, 'cash_account_id' => $cash, 'payment_method' => 'cash',
        'receipt_date' => date('Y-m-d'), 'amount' => 1800, 'description' => $tag,
    ], null, $tag.'-ar');
    p13_check($db->query("SELECT status FROM erp_ar_receipts WHERE id=$receipt")->fetchColumn() === 'draft', 'receipt draft missing');
    p13_expect('Maker/Checker', static fn () => ShellFormDomain::action('treasury.ar_receipt_confirm', 'erp_ar_receipts', $wid, $treasuryCompanyId, $uid, $receipt, []));
    p13_expect('وضعیت یا نوع این رکورد', static fn () => ShellFormDomain::action('posting.propose', 'shell_post_ar_receipt', $wid, $treasuryCompanyId, $uid, $receipt, []));
    InProcessKernel::useScope($viewerScope);
    p13_expect('permission_denied', static fn () => ShellFormDomain::action('treasury.ar_receipt_confirm', 'erp_ar_receipts', $wid, $treasuryCompanyId, $viewerExcelId, $receipt, []));
    InProcessKernel::clearScope();
    p13_expect('scope_required', static fn () => ShellFormDomain::action('treasury.ar_receipt_confirm', 'erp_ar_receipts', $wid, $treasuryCompanyId, $uid, $receipt, []));

    InProcessKernel::useScope($checker);
    $confirmed = ShellFormDomain::action('treasury.ar_receipt_confirm', 'erp_ar_receipts', $wid, $treasuryCompanyId, $checkerExcelId, $receipt, []);
    p13_check(($confirmed['status'] ?? '') === 'approved', 'receipt confirm did not approve');
    p13_check($db->query("SELECT status FROM erp_ar_receipts WHERE id=$receipt")->fetchColumn() === 'approved', 'receipt status was not approved');
    p13_check($cashMoves() === 0 && $vouchers() === 0, 'receipt confirm posted GL or cash');
    p13_check((int) $db->query("SELECT COALESCE(voucher_id,0) FROM erp_ar_receipts WHERE id=$receipt")->fetchColumn() === 0, 'receipt confirm wrote a voucher id');

    InProcessKernel::useScope($maker);
    $proposal = ShellFormDomain::action('posting.propose', 'shell_post_ar_receipt', $wid, $treasuryCompanyId, $uid, $receipt, [])['id'];
    ShellProposalWorkflow::transition($db, $checker, 'approve', $proposal, 1, $tag.'-ar-ap');
    p13_check($db->query("SELECT status FROM erp_ar_receipts WHERE id=$receipt")->fetchColumn() === 'approved' && $cashMoves() === 0 && $vouchers() === 0, 'proposal approval posted the receipt');
    $posted = ShellProposalWorkflow::transition($db, $checker, 'execute', $proposal, 2, $tag.'-ar-ex');
    p13_check(($posted['executed'] ?? false) === true, 'receipt post did not execute');
    p13_check($db->query("SELECT status FROM erp_ar_receipts WHERE id=$receipt")->fetchColumn() === 'posted', 'receipt was not posted after execute');
    p13_check($cashMoves() === 1 && $vouchers() === 1, 'receipt post did not write one cash row and voucher');

    InProcessKernel::useScope($maker);
    $payment = ShellFormDomain::save('draft', 'ap_payment', $wid, $treasuryCompanyId, $uid, [
        'party_id' => $supplier, 'cash_account_id' => $cash, 'payment_method' => 'bank_transfer',
        'payment_date' => date('Y-m-d'), 'amount' => 900, 'description' => $tag,
    ], null, $tag.'-ap');
    p13_expect('وضعیت یا نوع این رکورد', static fn () => ShellFormDomain::action('posting.propose', 'shell_post_ap_payment', $wid, $treasuryCompanyId, $uid, $payment, []));
    InProcessKernel::useScope($checker);
    ShellFormDomain::action('treasury.ap_payment_confirm', 'erp_ap_payments', $wid, $treasuryCompanyId, $checkerExcelId, $payment, []);
    p13_check($db->query("SELECT status FROM erp_ap_payments WHERE id=$payment")->fetchColumn() === 'approved', 'payment confirm did not approve');
    p13_check($cashMoves() === 1 && $vouchers() === 1, 'payment confirm posted GL or cash');
    InProcessKernel::useScope($maker);
    $payProposal = ShellFormDomain::action('posting.propose', 'shell_post_ap_payment', $wid, $treasuryCompanyId, $uid, $payment, [])['id'];
    ShellProposalWorkflow::transition($db, $checker, 'approve', $payProposal, 1, $tag.'-ap-ap');
    p13_check($db->query("SELECT status FROM erp_ap_payments WHERE id=$payment")->fetchColumn() === 'approved' && $cashMoves() === 1, 'payment proposal approval posted cash');
    ShellProposalWorkflow::transition($db, $checker, 'execute', $payProposal, 2, $tag.'-ap-ex');
    p13_check($db->query("SELECT status FROM erp_ap_payments WHERE id=$payment")->fetchColumn() === 'posted', 'payment was not posted after execute');
    p13_check($cashMoves() === 2 && $vouchers() === 2, 'payment post did not write cash and voucher');

    $checkerUser = User::query()->create([
        'name' => $tag.' checker http',
        'email' => strtolower($tag).'.checker.http@example.test',
        'password' => bcrypt('P13Test!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => true,
        'access_api' => true,
    ]);
    $createdErp[] = (int) $checkerUser->id;
    $db->prepare('INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at) VALUES (?,?,?,?,\'active\',NOW(),NOW())')
        ->execute([(int) $checkerUser->id, $checkerExcelId, $wid, $treasuryCompanyId]);
    $createdBindings[] = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at) VALUES (?,?,?,?,\'active\',NOW(),NOW())')
        ->execute([(int) $admin->id, $uid, $wid, $treasuryCompanyId]);
    $createdBindings[] = (int) $db->lastInsertId();

    [$status, $scopeOut, $scopeRaw] = $api($admin, 'PUT', '/aibridge/scope', [
        'workspace_id' => $wid,
        'company_id' => $treasuryCompanyId,
    ]);
    p13_check($status === 200 && ! empty($scopeOut['ok']), 'admin could not select treasury company: '.$scopeRaw);
    [$status, $httpReceipt, $httpReceiptRaw] = $api($admin, 'POST', '/ar-receipts', [
        'party_id' => $customer,
        'cash_account_id' => $cash,
        'payment_method' => 'pos',
        'receipt_date' => date('Y-m-d'),
        'amount' => 400,
        'description' => $tag.' http',
        'idempotency_key' => $tag.'-http-ar',
    ]);
    p13_check($status < 300 && ! empty($httpReceipt['id']), 'HTTP receipt draft failed: '.$httpReceiptRaw);
    $httpReceiptId = (int) $httpReceipt['id'];
    [$status, $httpConfirm, $httpConfirmRaw] = $api($admin, 'POST', '/ar-receipts/actions/sor-treasury-ar-receipt-confirm/run', [
        'ids' => [$httpReceiptId],
    ]);
    p13_check(in_array($status, [200, 422, 403], true), "maker HTTP confirm returned $status: $httpConfirmRaw");
    p13_check($db->query("SELECT status FROM erp_ar_receipts WHERE id=$httpReceiptId")->fetchColumn() === 'draft', 'maker HTTP confirm approved own receipt');
    p13_check($cashMoves() === 2 && $vouchers() === 2, 'maker HTTP confirm posted GL');

    [$status, $scopeOut, $scopeRaw] = $api($checkerUser, 'PUT', '/aibridge/scope', [
        'workspace_id' => $wid,
        'company_id' => $treasuryCompanyId,
    ]);
    p13_check($status === 200 && ! empty($scopeOut['ok']), 'checker could not select treasury company: '.$scopeRaw);
    [$status, , $httpConfirmRaw] = $api($checkerUser, 'POST', '/ar-receipts/actions/sor-treasury-ar-receipt-confirm/run', [
        'ids' => [$httpReceiptId],
    ]);
    p13_check($status < 300, 'checker HTTP confirm failed: '.$httpConfirmRaw);
    p13_check($db->query("SELECT status FROM erp_ar_receipts WHERE id=$httpReceiptId")->fetchColumn() === 'approved', 'HTTP confirm did not approve');
    p13_check($cashMoves() === 2 && $vouchers() === 2, 'HTTP confirm posted GL or cash');

    [$status] = $api($viewer, 'POST', '/ar-receipts/actions/sor-treasury-ar-receipt-confirm/run', [
        'ids' => [$httpReceiptId],
    ]);
    p13_check(in_array($status, [403, 404, 422], true), "viewer HTTP confirm returned $status");
    [$status] = $api($unmapped, 'POST', '/ar-receipts/actions/sor-treasury-ar-receipt-confirm/run', [
        'ids' => [$httpReceiptId],
    ]);
    p13_check(in_array($status, [403, 404, 422], true), "unmapped HTTP confirm returned $status");

    [$status, $scopeOut, $scopeRaw] = $api($admin, 'PUT', '/aibridge/scope', [
        'workspace_id' => $wid,
        'company_id' => $cid,
    ]);
    p13_check($status === 200 && ! empty($scopeOut['ok']), 'admin could not restore original company: '.$scopeRaw);

    $cleanup();
    $GLOBALS['p13_cleanup'] = null;
    InProcessKernel::clearScope();
    p13_check((int) $db->query('SELECT COUNT(*) FROM companies WHERE name LIKE '.$db->quote($tag.'%'))->fetchColumn() === 0, 'temporary companies were not removed');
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
        p13_check($now === $countBefore, $code.' fixture changed');
    }
    echo "SHELL_COMPANY_TREASURY_CONFIRM=PASS; company={$workCompanyId}; receipt={$receipt}; payment={$payment}; http_receipt={$httpReceiptId}\n";
} catch (Throwable $e) {
    p13_fail($e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
}
