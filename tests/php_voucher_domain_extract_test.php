<?php
/**
 * Root-equivalent voucher, profile and fiscal-close writers after extraction.
 * Runs only on the local exceldev_sor database and removes every tagged row.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root.'/app/Core/InProcessKernel.php';
InProcessKernel::boot($root);
$pdo = pdo();
if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    fwrite(STDERR, "FAIL: extract test only runs on the local exceldev_sor database\n");
    exit(1);
}

function vx_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function vx_expect(string $needle, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (!str_contains($e->getMessage(), $needle)) {
            vx_fail("expected '$needle' got ".$e->getMessage());
        }

        return;
    }
    vx_fail("expected failure containing '$needle'");
}

$tag = 'VXTEST'.strtoupper(bin2hex(random_bytes(3)));
$cid = 0;
$cleanup = static function () use ($pdo, &$cid): void {
    if ($cid < 1) {
        return;
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ($pdo->query('SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND COLUMN_NAME=\'company_id\'')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        if ($table === 'companies') {
            continue;
        }
        $pdo->exec("DELETE FROM `$table` WHERE company_id=".(int) $cid);
    }
    foreach (['acc_voucher_lines' => 'acc_vouchers'] as $child => $parent) {
        $pdo->exec("DELETE c FROM `$child` c LEFT JOIN `$parent` p ON p.id=c.voucher_id WHERE p.id IS NULL AND c.workspace_id=1");
    }
    $pdo->exec('DELETE FROM companies WHERE id='.(int) $cid);
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
};

try {
    $pdo->prepare("INSERT INTO companies (name, workspace_id, active, company_type, created_at, updated_at) VALUES (?,1,1,'بازرگانی',NOW(),NOW())")->execute([$tag]);
    $cid = (int) $pdo->lastInsertId();
    AccountingSchema::seedCompany(1, $cid);
    $pdo->prepare("INSERT INTO acc_accounts (workspace_id,company_id,code,name,account_type,nature,allow_posting,active,created_at,updated_at) VALUES
        (1,?,'1101','دریافتنی','asset','debit',1,1,NOW(),NOW()),
        (1,?,'4101','درآمد','income','credit',1,1,NOW(),NOW())")->execute([$cid, $cid]);
    $ar = (int) $pdo->query("SELECT id FROM acc_accounts WHERE company_id=$cid AND code='1101'")->fetchColumn();
    $rev = (int) $pdo->query("SELECT id FROM acc_accounts WHERE company_id=$cid AND code='4101'")->fetchColumn();
    $adminRole = (int) $pdo->query('SELECT role_id FROM workspace_members WHERE workspace_id=1 AND user_id=1')->fetchColumn();
    $permissions = array_column($pdo->query("SELECT p.permission_key FROM workspace_members m JOIN workspace_role_permissions rp ON rp.role_id=m.role_id JOIN workspace_permissions p ON p.id=rp.permission_id WHERE m.workspace_id=1 AND m.user_id=1")->fetchAll(), 'permission_key');
    InProcessKernel::useScope(['workspace_id' => 1, 'company_id' => $cid, 'excel_user_id' => 1, 'erpsmart_user_id' => 1, 'permissions' => $permissions]);

    vx_expect('سند حسابداری بالانس نیست', static fn () => VoucherDomain::save(1, $cid, 1, [
        'voucher_no' => $tag.'-BAD', 'voucher_date' => date('Y-m-d'), 'status' => 'draft',
        'lines' => [
            ['account_id' => $ar, 'debit' => 50, 'credit' => 0],
            ['account_id' => $rev, 'debit' => 0, 'credit' => 10],
        ],
    ]));
    $saved = VoucherDomain::save(1, $cid, 1, [
        'voucher_no' => $tag.'-OK', 'voucher_date' => date('Y-m-d'), 'voucher_type' => 'general', 'status' => 'draft',
        'description' => $tag,
        'lines' => [
            ['account_id' => $ar, 'debit' => 50, 'credit' => 0],
            ['account_id' => $rev, 'debit' => 0, 'credit' => 50],
        ],
    ]);
    if (($saved['status'] ?? '') !== 'draft' || (int) $pdo->query('SELECT COUNT(*) FROM acc_voucher_lines WHERE voucher_id='.(int) $saved['id'])->fetchColumn() !== 2) {
        vx_fail('extracted save did not store a balanced draft');
    }
    $posted = VoucherDomain::postDraft(1, $cid, 1, (int) $saved['id']);
    $replay = VoucherDomain::postDraft(1, $cid, 1, (int) $saved['id']);
    if (($posted['status'] ?? '') !== 'final' || ($replay['existing'] ?? false) !== true) {
        vx_fail('extracted postDraft was not idempotent');
    }

    $profile = CompanyProfileDomain::save(1, $cid, 1, [
        'trade_name' => $tag, 'activity_type' => 'بازرگانی', 'taxpayer_private_key' => 'secret-one',
    ]);
    $enc = (string) $pdo->query('SELECT taxpayer_private_key_enc FROM acc_company_profiles WHERE id='.(int) $profile['id'])->fetchColumn();
    CompanyProfileDomain::save(1, $cid, 1, ['trade_name' => $tag.' edited', 'taxpayer_private_key' => '']);
    $again = $pdo->query('SELECT trade_name,taxpayer_private_key_enc FROM acc_company_profiles WHERE id='.(int) $profile['id'])->fetch();
    if (($again['trade_name'] ?? '') !== $tag.' edited' || (string) ($again['taxpayer_private_key_enc'] ?? '') !== $enc || $enc === '') {
        vx_fail('profile save did not keep the previous private key');
    }

    $draft = VoucherDomain::save(1, $cid, 1, [
        'voucher_no' => $tag.'-HOLD', 'voucher_date' => date('Y-m-d'), 'status' => 'draft',
        'lines' => [
            ['account_id' => $ar, 'debit' => 5, 'credit' => 0],
            ['account_id' => $rev, 'debit' => 0, 'credit' => 5],
        ],
    ]);
    $fy = (int) $pdo->query("SELECT id FROM acc_fiscal_years WHERE company_id=$cid AND status='open' LIMIT 1")->fetchColumn();
    vx_expect('اسناد موقت این دوره را تعیین تکلیف کنید', static fn () => FiscalYearDomain::close(1, $cid, 1, $fy));
    VoucherDomain::deleteDraft(1, $cid, 1, (int) $draft['id']);
    FiscalYearDomain::close(1, $cid, 1, $fy);
    if ($pdo->query("SELECT status FROM acc_fiscal_years WHERE id=$fy")->fetchColumn() !== 'closed') {
        vx_fail('fiscal close did not close the year');
    }
    vx_expect('سال مالی باز پیدا نشد', static fn () => FiscalYearDomain::close(1, $cid, 1, $fy));
    unset($adminRole);
} catch (Throwable $e) {
    $cleanup();
    InProcessKernel::clearScope();
    vx_fail($e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
}
$cleanup();
InProcessKernel::clearScope();
if ((int) $pdo->query("SELECT COUNT(*) FROM companies WHERE name LIKE 'VXTEST%'")->fetchColumn() !== 0) {
    vx_fail('fixture company was not removed');
}
echo "VOUCHER DOMAIN EXTRACT TEST: PASS\n";
