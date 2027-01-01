<?php
/**
 * R03 / ED-ACC-003 — draft voucher edit with the same VoucherDomain rules as save.
 * Runs only against the local exceldev_sor database and removes every tagged row.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_voucher_draft_edit_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root.'/app/Core/InProcessKernel.php';
InProcessKernel::boot($root);
$pdo = pdo();
if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    fwrite(STDERR, "FAIL: voucher draft edit test only runs on the local exceldev_sor database\n");
    exit(1);
}

function ve_fail(string $msg): void
{
    throw new RuntimeException($msg);
}

function ve_expect(string $needle, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (! str_contains($e->getMessage(), $needle)) {
            ve_fail("expected '$needle' got ".$e->getMessage());
        }

        return;
    }
    ve_fail("expected failure containing '$needle'");
}

$tag = 'R03V'.strtoupper(bin2hex(random_bytes(3)));
$ids = ['company' => 0, 'other' => 0, 'viewer' => 0, 'role' => 0];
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
$before = [];
foreach ($fixtures as $code => $sql) {
    $before[$code] = (int) $pdo->query($sql)->fetchColumn();
}

$cleanup = static function () use ($pdo, &$ids): void {
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach (['company', 'other'] as $key) {
        $cid = (int) $ids[$key];
        if ($cid < 1) {
            continue;
        }
        foreach ($pdo->query('SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND COLUMN_NAME=\'company_id\'')->fetchAll(PDO::FETCH_COLUMN) as $table) {
            if ($table === 'companies') {
                continue;
            }
            $pdo->exec("DELETE FROM `$table` WHERE company_id=".(int) $cid);
        }
        $pdo->exec('DELETE FROM companies WHERE id='.$cid);
    }
    $pdo->exec("DELETE c FROM acc_voucher_lines c LEFT JOIN acc_vouchers p ON p.id=c.voucher_id WHERE p.id IS NULL AND c.workspace_id=1");
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    if ($ids['viewer']) {
        $pdo->exec('DELETE FROM workspace_members WHERE user_id='.(int) $ids['viewer']);
        $pdo->exec('DELETE FROM users WHERE id='.(int) $ids['viewer']);
    }
    if ($ids['role']) {
        $pdo->exec('DELETE FROM workspace_role_permissions WHERE role_id='.(int) $ids['role']);
        $pdo->exec('DELETE FROM workspace_roles WHERE id='.(int) $ids['role']);
    }
};

try {
    if (ShellFormDomain::permission('draft', 'voucher', 'update') !== 'accounting.vouchers.manage') {
        ve_fail('voucher draft update permission is closed');
    }
    if (ShellFormDomain::permission('draft', 'sales', 'update') !== null) {
        ve_fail('sales draft update should stay closed');
    }
    if (ShellFormDomain::permission('draft', 'voucher', 'delete') !== 'accounting.vouchers.manage') {
        ve_fail('voucher draft delete permission changed');
    }

    $pdo->prepare("INSERT INTO companies (name, workspace_id, active, company_type, created_at, updated_at) VALUES (?,1,1,'بازرگانی',NOW(),NOW())")->execute([$tag]);
    $cid = $ids['company'] = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO companies (name, workspace_id, active, company_type, created_at, updated_at) VALUES (?,1,1,'بازرگانی',NOW(),NOW())")->execute([$tag.'-OTH']);
    $other = $ids['other'] = (int) $pdo->lastInsertId();
    AccountingSchema::seedCompany(1, $cid);
    AccountingSchema::seedCompany(1, $other);
    $pdo->prepare("INSERT INTO acc_accounts (workspace_id,company_id,code,name,account_type,nature,allow_posting,active,created_at,updated_at) VALUES
        (1,?,'1101','دریافتنی','asset','debit',1,1,NOW(),NOW()),
        (1,?,'4101','درآمد','income','credit',1,1,NOW(),NOW()),
        (1,?,'1101','دریافتنی','asset','debit',1,1,NOW(),NOW()),
        (1,?,'4101','درآمد','income','credit',1,1,NOW(),NOW())")->execute([$cid, $cid, $other, $other]);
    $ar = (int) $pdo->query("SELECT id FROM acc_accounts WHERE company_id=$cid AND code='1101'")->fetchColumn();
    $rev = (int) $pdo->query("SELECT id FROM acc_accounts WHERE company_id=$cid AND code='4101'")->fetchColumn();
    $otherAr = (int) $pdo->query("SELECT id FROM acc_accounts WHERE company_id=$other AND code='1101'")->fetchColumn();

    $pdo->prepare('INSERT INTO workspace_roles (workspace_id,name,role_key) VALUES (1,?,?)')->execute([$tag, strtolower($tag)]);
    $ids['role'] = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO workspace_role_permissions (role_id, permission_id) SELECT ?, id FROM workspace_permissions WHERE permission_key IN ('accounting.vouchers.view')")->execute([$ids['role']]);
    $pdo->prepare("INSERT INTO users (name,email,status,is_platform_admin,role,created_at,updated_at) VALUES (?,?, 'active',0,'accountant',NOW(),NOW())")->execute([$tag.' viewer', strtolower($tag).'.viewer@example.test']);
    $ids['viewer'] = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO workspace_members (workspace_id,user_id,role_id,status) VALUES (1,?,?,'active')")->execute([$ids['viewer'], $ids['role']]);

    $permissions = static fn (int $uid): array => array_column($pdo->query("SELECT p.permission_key FROM workspace_members m JOIN workspace_role_permissions rp ON rp.role_id=m.role_id JOIN workspace_permissions p ON p.id=rp.permission_id WHERE m.workspace_id=1 AND m.user_id=$uid")->fetchAll(), 'permission_key');
    $scope = static fn (int $uid, int $company): array => ['workspace_id' => 1, 'company_id' => $company, 'excel_user_id' => $uid, 'erpsmart_user_id' => 1, 'permissions' => $permissions($uid)];
    $maker = $scope(1, $cid);
    $viewer = $scope($ids['viewer'], $cid);
    $lines = static fn (float $debit, float $credit, int $debitAcc, int $creditAcc): array => [
        ['account_id' => $debitAcc, 'debit' => $debit, 'credit' => 0],
        ['account_id' => $creditAcc, 'debit' => 0, 'credit' => $credit],
    ];
    $row = static function (int $id) use ($pdo): array {
        $st = $pdo->prepare('SELECT voucher_no,voucher_date,voucher_type,status,description,total_debit,total_credit FROM acc_vouchers WHERE id=?');
        $st->execute([$id]);

        return $st->fetch(PDO::FETCH_ASSOC) ?: [];
    };

    InProcessKernel::useScope($maker);
    $created = ShellFormDomain::save('draft', 'voucher', 1, $cid, 1, [
        'voucher_date' => date('Y-m-d'),
        'voucher_type' => 'general',
        'description' => $tag.' original',
        'lines' => $lines(100, 100, $ar, $rev),
    ], null, 'r03-create-'.strtolower($tag));
    $beforeRow = $row($created);
    if (($beforeRow['status'] ?? '') !== 'draft' || (int) $pdo->query("SELECT COUNT(*) FROM acc_voucher_lines WHERE voucher_id=$created")->fetchColumn() !== 2) {
        ve_fail('create did not store a balanced draft');
    }

    $jalali = Jalali::fromGregorian(date('Y-m-d'));
    if ($jalali === '') {
        ve_fail('could not build a Jalali date for today');
    }
    $updatedId = ShellFormDomain::save('draft', 'voucher', 1, $cid, 1, [
        'voucher_no' => $beforeRow['voucher_no'],
        'voucher_date' => $jalali,
        'voucher_type' => 'adjustment',
        'description' => $tag.' edited',
        'lines' => $lines(150, 150, $ar, $rev),
    ], $created, 'r03-edit-'.strtolower($tag));
    $after = $row($created);
    if ($updatedId !== $created || ($after['status'] ?? '') !== 'draft' || ($after['description'] ?? '') !== $tag.' edited'
        || ($after['voucher_type'] ?? '') !== 'adjustment' || (float) $after['total_debit'] !== 150.0 || (float) $after['total_credit'] !== 150.0) {
        ve_fail('balanced draft update did not rewrite header and totals');
    }
    if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $after['voucher_date']) || (string) $after['voucher_date'] !== date('Y-m-d')) {
        ve_fail('Jalali edit date was not stored as Y-m-d');
    }
    if ((int) $pdo->query("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid")->fetchColumn() !== 1) {
        ve_fail('draft edit created an extra voucher');
    }
    if ((int) $pdo->query("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid AND status='final'")->fetchColumn() !== 0) {
        ve_fail('draft edit posted GL');
    }

    ve_expect('سند حسابداری بالانس نیست', static fn () => ShellFormDomain::save('draft', 'voucher', 1, $cid, 1, [
        'voucher_no' => $after['voucher_no'],
        'voucher_date' => date('Y-m-d'),
        'description' => $tag.' unbalanced',
        'lines' => $lines(150, 40, $ar, $rev),
    ], $created, 'r03-unbal-'.strtolower($tag)));
    $still = $row($created);
    if ((float) $still['total_debit'] !== 150.0 || ($still['description'] ?? '') !== $tag.' edited') {
        ve_fail('unbalanced update mutated the draft');
    }

    ve_expect('تاریخ سند معتبر نیست', static fn () => ShellFormDomain::save('draft', 'voucher', 1, $cid, 1, [
        'voucher_no' => $after['voucher_no'],
        'voucher_date' => '1402/12/30',
        'description' => $tag.' bad-date',
        'lines' => $lines(150, 150, $ar, $rev),
    ], $created, 'r03-baddate-'.strtolower($tag)));

    ve_expect('شرکت فعال انتخاب نشده است', static fn () => VoucherDomain::updateDraft(1, 0, 1, $created, [
        'voucher_no' => $after['voucher_no'],
        'voucher_date' => date('Y-m-d'),
        'lines' => $lines(150, 150, $ar, $rev),
    ]));

    InProcessKernel::useScope($viewer);
    ve_expect('permission_denied', static fn () => ShellFormDomain::save('draft', 'voucher', 1, $cid, $ids['viewer'], [
        'voucher_no' => $after['voucher_no'],
        'voucher_date' => date('Y-m-d'),
        'description' => $tag.' denied',
        'lines' => $lines(150, 150, $ar, $rev),
    ], $created, 'r03-deny-'.strtolower($tag)));

    InProcessKernel::useScope($scope(1, $other));
    ve_expect('سند حسابداری پیدا نشد', static fn () => VoucherDomain::updateDraft(1, $other, 1, $created, [
        'voucher_no' => $after['voucher_no'],
        'voucher_date' => date('Y-m-d'),
        'lines' => $lines(10, 10, $otherAr, $otherAr),
    ]));
    ve_expect('سند حسابداری پیدا نشد', static fn () => ShellFormDomain::save('draft', 'voucher', 1, $other, 1, [
        'voucher_no' => $after['voucher_no'],
        'voucher_date' => date('Y-m-d'),
        'lines' => $lines(10, 10, $otherAr, (int) $pdo->query("SELECT id FROM acc_accounts WHERE company_id=$other AND code='4101'")->fetchColumn()),
    ], $created, 'r03-other-'.strtolower($tag)));

    InProcessKernel::useScope($maker);
    VoucherDomain::postDraft(1, $cid, 1, $created);
    if (($row($created)['status'] ?? '') !== 'final') {
        ve_fail('postDraft did not finalize the edited voucher');
    }
    ve_expect('فقط پیش‌نویس سند حسابداری قابل ویرایش است', static fn () => ShellFormDomain::save('draft', 'voucher', 1, $cid, 1, [
        'voucher_no' => $after['voucher_no'],
        'voucher_date' => date('Y-m-d'),
        'description' => $tag.' posted-edit',
        'lines' => $lines(150, 150, $ar, $rev),
    ], $created, 'r03-posted-'.strtolower($tag)));
    ve_expect('فقط پیش‌نویس سند حسابداری قابل حذف است', static fn () => ShellFormDomain::delete('draft', 'voucher', 1, $cid, 1, $created));
    if (($row($created)['description'] ?? '') !== $tag.' edited' || ($row($created)['status'] ?? '') !== 'final') {
        ve_fail('posted voucher was mutated by a rejected edit');
    }

    $hold = ShellFormDomain::save('draft', 'voucher', 1, $cid, 1, [
        'voucher_date' => date('Y-m-d'),
        'description' => $tag.' hold',
        'lines' => $lines(20, 20, $ar, $rev),
    ], null, 'r03-hold-'.strtolower($tag));
    ShellFormDomain::delete('draft', 'voucher', 1, $cid, 1, $hold);
    if ((int) $pdo->query("SELECT COUNT(*) FROM acc_vouchers WHERE id=$hold")->fetchColumn() !== 0) {
        ve_fail('draft delete after edit work failed');
    }
} catch (Throwable $e) {
    $cleanup();
    InProcessKernel::clearScope();
    fwrite(STDERR, 'FAIL: '.$e->getMessage().' @ '.$e->getFile().':'.$e->getLine()."\n");
    exit(1);
}
$cleanup();
InProcessKernel::clearScope();
if ((int) $pdo->query("SELECT COUNT(*) FROM companies WHERE name LIKE 'R03V%'")->fetchColumn() !== 0) {
    fwrite(STDERR, "FAIL: fixture company was not removed\n");
    exit(1);
}
foreach ($fixtures as $code => $sql) {
    if ((int) $pdo->query($sql)->fetchColumn() !== $before[$code]) {
        fwrite(STDERR, "FAIL: $code fixture count changed\n");
        exit(1);
    }
}
echo "SHELL VOUCHER DRAFT EDIT TEST: PASS\n";
