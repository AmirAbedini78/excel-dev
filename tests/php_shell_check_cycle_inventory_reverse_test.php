<?php
/**
 * P15: check status transition proposals and inventory movement reverse proposals.
 * Local exceldev_sor only; removes temporary rows. CHK-100 seed must stay untouched.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root.'/app/Core/InProcessKernel.php';
InProcessKernel::boot($root);
$pdo = pdo();
if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    fwrite(STDERR, "FAIL: P15 test only runs on the local exceldev_sor database\n");
    exit(1);
}

function p15_fail(string $msg): void
{
    if (isset($GLOBALS['p15_cleanup']) && is_callable($GLOBALS['p15_cleanup'])) {
        ($GLOBALS['p15_cleanup'])();
        InProcessKernel::clearScope();
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function p15_expect(string $needle, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (!str_contains($e->getMessage(), $needle)) {
            p15_fail("expected '$needle' got ".$e->getMessage());
        }

        return;
    }
    p15_fail("expected failure containing '$needle'");
}

function p15_on_hand(PDO $pdo, int $cid, int $wh, int $item): float
{
    return (float) $pdo->query("SELECT COALESCE(SUM(CASE WHEN direction='in' THEN quantity ELSE -quantity END),0) FROM acc_stock_movements WHERE workspace_id=1 AND company_id=$cid AND warehouse_id=$wh AND item_id=$item AND status='posted'")->fetchColumn();
}

$tag = 'P15'.strtoupper(bin2hex(random_bytes(3)));
$ids = ['company' => 0, 'checker' => 0, 'viewer' => 0, 'role' => 0];
$chkSeed = $pdo->query("SELECT status,due_date,company_id FROM acc_checks WHERE check_no='CHK-100' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (!$chkSeed || ($chkSeed['status'] ?? '') !== 'open' || ($chkSeed['due_date'] ?? '') !== '2026-12-28') {
    p15_fail('CHK-100 seed must be open with due 2026-12-28 before test');
}

$cleanup = static function () use ($pdo, &$ids, $tag, $chkSeed): void {
    $cid = (int) $ids['company'];
    if ($cid > 0) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($pdo->query('SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND COLUMN_NAME=\'company_id\'')->fetchAll(PDO::FETCH_COLUMN) as $table) {
            if ($table === 'companies') {
                continue;
            }
            $pdo->exec("DELETE FROM `$table` WHERE company_id=".(int) $cid);
        }
        foreach (['acc_sales_lines' => 'acc_sales_docs', 'acc_purchase_lines' => 'acc_purchase_docs', 'acc_voucher_lines' => 'acc_vouchers', 'acc_inventory_receipt_lines' => 'acc_inventory_receipts'] as $child => $parent) {
            $fk = ['acc_sales_lines' => 'sales_doc_id', 'acc_purchase_lines' => 'purchase_doc_id', 'acc_voucher_lines' => 'voucher_id', 'acc_inventory_receipt_lines' => 'receipt_id'][$child];
            $pdo->exec("DELETE c FROM `$child` c LEFT JOIN `$parent` p ON p.id=c.$fk WHERE p.id IS NULL AND c.workspace_id=1");
        }
        $pdo->exec('DELETE FROM companies WHERE id='.$cid);
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    }
    foreach (['checker', 'viewer'] as $who) {
        if ($ids[$who]) {
            $pdo->exec('DELETE FROM workspace_members WHERE user_id='.(int) $ids[$who]);
            $pdo->exec('DELETE FROM users WHERE id='.(int) $ids[$who]);
        }
    }
    if ($ids['role']) {
        $pdo->exec('DELETE FROM workspace_role_permissions WHERE role_id='.(int) $ids['role']);
        $pdo->exec('DELETE FROM workspace_roles WHERE id='.(int) $ids['role']);
    }
    $pdo->exec("DELETE FROM acc_checks WHERE check_no LIKE '".$tag."%' AND company_id!=".(int) ($chkSeed['company_id'] ?? 1));
};
$GLOBALS['p15_cleanup'] = $cleanup;

try {
    $pdo->prepare("INSERT INTO companies (name, workspace_id, active, company_type, created_at, updated_at) VALUES (?,1,1,'بازرگانی',NOW(),NOW())")->execute([$tag]);
    $cid = $ids['company'] = (int) $pdo->lastInsertId();
    AccountingSchema::seedCompany(1, $cid);
    $pdo->prepare("INSERT INTO acc_parties (workspace_id,company_id,code,name,party_type,active,credit_limit,created_at,updated_at) VALUES (1,?,'C-P',?,'customer',1,0,NOW(),NOW())")->execute([$cid, $tag.' مشتری']);
    $customer = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_items (workspace_id,company_id,code,name,item_type,purchase_price_1,active,created_at,updated_at) VALUES (1,?,'SKU-P',?,'goods',0,1,NOW(),NOW())")->execute([$cid, $tag.' کالا']);
    $item = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_warehouses (workspace_id,company_id,code,name,warehouse_type,active,created_at,updated_at) VALUES (1,?,'WH-P',?,'general',1,NOW(),NOW())")->execute([$cid, $tag.' انبار']);
    $warehouse = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_cash_accounts (workspace_id,company_id,account_kind,code,name,opening_balance,active,created_at,updated_at) VALUES (1,?,'cash','CASH-P',?,0,1,NOW(),NOW())")->execute([$cid, $tag.' صندوق']);
    $cash = (int) $pdo->lastInsertId();

    $adminRole = (int) $pdo->query('SELECT role_id FROM workspace_members WHERE workspace_id=1 AND user_id=1')->fetchColumn();
    $pdo->prepare('INSERT INTO workspace_roles (workspace_id,name,role_key) VALUES (1,?,?)')->execute([$tag, strtolower($tag)]);
    $ids['role'] = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO workspace_role_permissions (role_id, permission_id) SELECT ?, id FROM workspace_permissions WHERE permission_key IN (\'ai.use\',\'ai.actions.approve\',\'inventory.view\')')->execute([$ids['role']]);
    foreach (['checker' => $adminRole, 'viewer' => $ids['role']] as $who => $role) {
        $pdo->prepare("INSERT INTO users (name,email,status,is_platform_admin,role,created_at,updated_at) VALUES (?,?, 'active',0,'accountant',NOW(),NOW())")->execute([$tag.' '.$who, strtolower($tag).".$who@example.test"]);
        $ids[$who] = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO workspace_members (workspace_id,user_id,role_id,status) VALUES (1,?,?,'active')")->execute([$ids[$who], $role]);
    }

    $permissions = static fn (int $uid): array => array_column($pdo->query("SELECT p.permission_key FROM workspace_members m JOIN workspace_role_permissions rp ON rp.role_id=m.role_id JOIN workspace_permissions p ON p.id=rp.permission_id WHERE m.workspace_id=1 AND m.user_id=$uid")->fetchAll(), 'permission_key');
    $scope = static fn (int $uid, int $company): array => ['workspace_id' => 1, 'company_id' => $company, 'excel_user_id' => $uid, 'erpsmart_user_id' => 1, 'permissions' => $permissions($uid)];
    $maker = $scope(1, $cid);
    $checker = $scope($ids['checker'], $cid);
    $viewer = $scope($ids['viewer'], $cid);

    InProcessKernel::useScope($maker);
    $checkProposal = ShellFormDomain::action('posting.propose', 'shell_create_check', 1, $cid, 1, $cash, [
        'direction' => 'receivable',
        'check_no' => $tag.'-CHK',
        'amount' => 5000,
        'due_date' => '2026-06-01',
        'party_id' => $customer,
    ])['id'];
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $checkProposal, 1, $tag.'-chk-ap');
    $checkExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $checkProposal, 2, $tag.'-chk-ex');
    $checkId = (int) $pdo->query("SELECT id FROM acc_checks WHERE company_id=$cid AND check_no='".$tag."-CHK'")->fetchColumn();
    if (($checkExec['executed'] ?? false) !== true || $checkId < 1 || $pdo->query("SELECT status FROM acc_checks WHERE id=$checkId")->fetchColumn() !== 'open') {
        p15_fail('temporary check was not created open');
    }

    InProcessKernel::useScope($maker);
    $transProposal = ShellFormDomain::action('posting.propose', 'shell_transition_check', 1, $cid, 1, $checkId, [
        'target_status' => 'received',
    ])['id'];
    if ($pdo->query("SELECT status FROM acc_checks WHERE id=$checkId")->fetchColumn() !== 'open') {
        p15_fail('check transition proposal changed status early');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $transProposal, 1, $tag.'-trx-ap');
    if ($pdo->query("SELECT status FROM acc_checks WHERE id=$checkId")->fetchColumn() !== 'open') {
        p15_fail('approval alone transitioned check status');
    }
    p15_expect('permission_denied', static fn () => ShellProposalWorkflow::transition($pdo, $viewer, 'execute', $transProposal, 2, $tag.'-trx-vw'));
    p15_expect('proposal_not_scoped', static fn () => ShellProposalWorkflow::transition($pdo, $scope(1, $cid + 99999), 'execute', $transProposal, 2, $tag.'-trx-xc'));
    $transExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $transProposal, 2, $tag.'-trx-ex');
    $transReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $transProposal, 2, $tag.'-trx-ex');
    if (($transExec['executed'] ?? false) !== true || ($transReplay['replay'] ?? false) !== true
        || $pdo->query("SELECT status FROM acc_checks WHERE id=$checkId")->fetchColumn() !== 'received') {
        p15_fail('check transition did not execute once to received');
    }

    $seedAfter = $pdo->query("SELECT status,due_date FROM acc_checks WHERE check_no='CHK-100'")->fetch(PDO::FETCH_ASSOC);
    if (($seedAfter['status'] ?? '') !== 'open' || ($seedAfter['due_date'] ?? '') !== '2026-12-28') {
        p15_fail('CHK-100 seed was mutated');
    }

    $vouchersBefore = (int) $pdo->query("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid")->fetchColumn();
    $onHandBefore = p15_on_hand($pdo, $cid, $warehouse, $item);
    $fakePo = 880000 + random_int(1, 9999);
    InProcessKernel::useScope($checker);
    $fg = InventoryDomain::receiveFinishedGoods(1, $cid, $ids['checker'], [
        'production_order_id' => $fakePo,
        'warehouse_id' => $warehouse,
        'lines' => [['item_id' => $item, 'quantity' => '4.0000', 'unit_cost' => '250.00']],
        'idempotency_key' => hash('sha256', $tag.'-fg-in'),
    ]);
    $movementId = (int) ($fg['movement_ids'][0] ?? 0);
    if ($movementId < 1 || p15_on_hand($pdo, $cid, $warehouse, $item) !== $onHandBefore + 4.0) {
        p15_fail('finished-goods receipt did not post stock');
    }

    InProcessKernel::useScope($maker);
    $revProposal = ShellFormDomain::action('posting.propose', 'shell_reverse_inventory_movement', 1, $cid, 1, $movementId, [
        'notes' => $tag.' reverse',
    ])['id'];
    if (p15_on_hand($pdo, $cid, $warehouse, $item) !== $onHandBefore + 4.0) {
        p15_fail('reverse proposal changed on-hand stock');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $revProposal, 1, $tag.'-rev-ap');
    if (p15_on_hand($pdo, $cid, $warehouse, $item) !== $onHandBefore + 4.0) {
        p15_fail('approval alone reversed stock');
    }
    $revExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $revProposal, 2, $tag.'-rev-ex');
    $revReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $revProposal, 2, $tag.'-rev-ex');
    if (($revExec['executed'] ?? false) !== true || ($revReplay['replay'] ?? false) !== true
        || abs(p15_on_hand($pdo, $cid, $warehouse, $item) - $onHandBefore) > 0.0001) {
        p15_fail('inventory reverse did not restore on-hand quantity');
    }
    $route = (string) (($revExec['domain_result'] ?? [])['route'] ?? '');
    if (!preg_match('#^/stock-movements/(\d+)$#', $route, $routeMatch)) {
        p15_fail('inventory reverse execute did not return a stock-movements route');
    }
    $routeMovement = (int) $routeMatch[1];
    $routeRow = $pdo->query("SELECT id,direction,source_type FROM acc_stock_movements WHERE id=$routeMovement AND workspace_id=1 AND company_id=$cid LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if (!$routeRow) {
        p15_fail('inventory reverse result route id is not an acc_stock_movements row for this company');
    }
    if ((string) ($routeRow['direction'] ?? '') !== 'out') {
        p15_fail('inventory reverse result route should point at the outbound reversal movement');
    }
    $vouchersAfter = (int) $pdo->query("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid")->fetchColumn();
    if ($vouchersAfter !== $vouchersBefore) {
        p15_fail('inventory reverse wrote GL vouchers');
    }

    $cleanup();
    InProcessKernel::clearScope();
    $seedFinal = $pdo->query("SELECT status,due_date FROM acc_checks WHERE check_no='CHK-100'")->fetch(PDO::FETCH_ASSOC);
    if (($seedFinal['status'] ?? '') !== 'open' || ($seedFinal['due_date'] ?? '') !== '2026-12-28') {
        p15_fail('CHK-100 seed mutated after cleanup');
    }
    fwrite(STDOUT, "PASS: php_shell_check_cycle_inventory_reverse_test.php\n");
} catch (Throwable $e) {
    p15_fail($e->getMessage());
}