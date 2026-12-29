<?php
/**
 * Shell posting through propose -> approve -> execute.
 * Runs only against the local exceldev_sor database and removes every row it creates.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root.'/app/Core/InProcessKernel.php';
InProcessKernel::boot($root);
$pdo = pdo();
if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    fwrite(STDERR, "FAIL: posting test only runs on the local exceldev_sor database\n");
    exit(1);
}

function sp_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function sp_expect(string $needle, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (!str_contains($e->getMessage(), $needle)) {
            sp_fail("expected '$needle' got ".$e->getMessage());
        }

        return;
    }
    sp_fail("expected failure containing '$needle'");
}

$tag = 'SPTEST'.strtoupper(bin2hex(random_bytes(3)));
$ids = ['company' => 0, 'checker' => 0, 'viewer' => 0, 'role' => 0, 'docs' => []];

$cleanup = static function () use ($pdo, &$ids, $tag): void {
    $cid = (int) $ids['company'];
    if ($cid > 0) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($pdo->query('SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND COLUMN_NAME=\'company_id\'')->fetchAll(PDO::FETCH_COLUMN) as $table) {
            if ($table === 'companies') {
                continue;
            }
            $pdo->exec("DELETE FROM `$table` WHERE company_id=".(int) $cid);
        }
        foreach (['acc_sales_lines' => 'acc_sales_docs', 'acc_purchase_lines' => 'acc_purchase_docs', 'acc_voucher_lines' => 'acc_vouchers', 'acc_inventory_receipt_lines' => 'acc_inventory_receipts', 'erp_p2p_vendor_bill_lines' => 'erp_p2p_vendor_bills'] as $child => $parent) {
            $fk = ['acc_sales_lines' => 'sales_doc_id', 'acc_purchase_lines' => 'purchase_doc_id', 'acc_voucher_lines' => 'voucher_id', 'acc_inventory_receipt_lines' => 'receipt_id', 'erp_p2p_vendor_bill_lines' => 'bill_id'][$child];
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
};

try {
    $pdo->prepare("INSERT INTO companies (name, workspace_id, active, company_type, created_at, updated_at) VALUES (?,1,1,'بازرگانی',NOW(),NOW())")->execute([$tag]);
    $cid = $ids['company'] = (int) $pdo->lastInsertId();
    AccountingSchema::seedCompany(1, $cid);
    $pdo->prepare("INSERT INTO acc_parties (workspace_id,company_id,code,name,party_type,active,credit_limit,created_at,updated_at) VALUES (1,?,'S-T',?,'supplier',1,0,NOW(),NOW())")->execute([$cid, $tag.' تأمین']);
    $party = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_items (workspace_id,company_id,code,name,item_type,purchase_price_1,active,created_at,updated_at) VALUES (1,?,'SKU-T',?,'goods',0,1,NOW(),NOW())")->execute([$cid, $tag.' کالا']);
    $item = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_warehouses (workspace_id,company_id,code,name,warehouse_type,active,created_at,updated_at) VALUES (1,?,'WH-T',?,'general',1,NOW(),NOW())")->execute([$cid, $tag.' انبار']);
    $warehouse = (int) $pdo->lastInsertId();

    $adminRole = (int) $pdo->query('SELECT role_id FROM workspace_members WHERE workspace_id=1 AND user_id=1')->fetchColumn();
    $pdo->prepare("INSERT INTO workspace_roles (workspace_id,name,role_key) VALUES (1,?,?)")->execute([$tag, strtolower($tag)]);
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

    $count = static fn (string $sql): int => (int) $pdo->query($sql)->fetchColumn();
    $receipts = static fn (): int => $count("SELECT COUNT(*) FROM acc_inventory_receipts WHERE company_id=$cid");
    $movements = static fn (): int => $count("SELECT COUNT(*) FROM acc_stock_movements WHERE company_id=$cid");

    InProcessKernel::useScope($maker);
    $doc = ShellFormDomain::save('draft', 'purchase', 1, $cid, 1, [
        'party_id' => $party, 'document_date' => date('Y-m-d'), 'doc_type' => 'purchase_invoice_goods',
        'lines' => [['item_id' => $item, 'quantity' => 3, 'unit_price' => 1000, 'discount_amount' => 0]],
    ], null, 'sptest-'.strtolower($tag));
    if ($receipts() !== 0 || $movements() !== 0) {
        sp_fail('purchase draft moved stock');
    }

    $proposal = ShellFormDomain::action('posting.propose', 'shell_inventory_receipt', 1, $cid, 1, $doc, ['warehouse_id' => $warehouse])['id'];
    $again = ShellFormDomain::action('posting.propose', 'shell_inventory_receipt', 1, $cid, 1, $doc, ['warehouse_id' => $warehouse])['id'];
    if ($proposal !== $again) {
        sp_fail('identical proposal was duplicated');
    }
    if ($receipts() !== 0 || $movements() !== 0) {
        sp_fail('proposal moved stock');
    }
    $version = (int) $pdo->query("SELECT row_version FROM ai_action_proposals WHERE id=$proposal")->fetchColumn();
    sp_expect('invalid_transition', static fn () => ShellProposalWorkflow::transition($pdo, $maker, 'execute', $proposal, $version, 'sptest-early-0001'));

    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $proposal, $version, 'sptest-approve-0001');
    if ($receipts() !== 0 || $movements() !== 0 || $pdo->query("SELECT status FROM ai_action_proposals WHERE id=$proposal")->fetchColumn() !== 'approved') {
        sp_fail('approval alone changed stock or status');
    }

    $version++;
    sp_expect('permission_denied', static fn () => ShellProposalWorkflow::transition($pdo, $viewer, 'execute', $proposal, $version, 'sptest-viewer-0001'));
    $otherCompany = (int) $pdo->query("SELECT id FROM companies WHERE workspace_id=1 AND active=1 AND id<>$cid ORDER BY id LIMIT 1")->fetchColumn();
    sp_expect('proposal_not_scoped', static fn () => ShellProposalWorkflow::transition($pdo, $scope(1, $otherCompany), 'execute', $proposal, $version, 'sptest-cross-00001'));
    sp_expect('version_conflict', static fn () => ShellProposalWorkflow::transition($pdo, $checker, 'execute', $proposal, $version + 5, 'sptest-stale-0001'));
    if ($receipts() !== 0) {
        sp_fail('denied execution posted a receipt');
    }

    $executed = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $proposal, $version, 'sptest-exec-000001');
    if (($executed['executed'] ?? false) !== true || ($executed['posting'] ?? '') !== 'stock') {
        sp_fail('execute did not report the stock posting');
    }
    if ($receipts() !== 1 || $movements() !== 1) {
        sp_fail('execute did not post exactly one receipt and movement');
    }
    $replay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $proposal, $version, 'sptest-exec-000001');
    $repeat = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $proposal, $version + 1, 'sptest-exec-000002');
    if (($replay['replay'] ?? false) !== true || ($repeat['replay'] ?? false) !== true || $receipts() !== 1 || $movements() !== 1) {
        sp_fail('repeat execution posted again');
    }
    if ((float) $pdo->query("SELECT COALESCE(SUM(quantity),0) FROM acc_stock_movements WHERE company_id=$cid AND direction='in'")->fetchColumn() !== 3.0) {
        sp_fail('posted quantity mismatch');
    }
    InProcessKernel::useScope($maker);
    sp_expect('ردیف دریافت‌نشده‌ای', static fn () => ShellPostingDomain::propose('shell_inventory_receipt', 1, $cid, 1, $doc, ['warehouse_id' => $warehouse]));

    // A changed record invalidates its open proposal.
    $doc2 = ShellFormDomain::save('draft', 'purchase', 1, $cid, 1, [
        'party_id' => $party, 'document_date' => date('Y-m-d'), 'doc_type' => 'purchase_invoice_goods',
        'lines' => [['item_id' => $item, 'quantity' => 2, 'unit_price' => 500, 'discount_amount' => 0]],
    ], null, 'sptest2-'.strtolower($tag));
    $p2 = ShellFormDomain::action('posting.propose', 'shell_inventory_receipt', 1, $cid, 1, $doc2, ['warehouse_id' => $warehouse])['id'];
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $p2, 1, 'sptest-approve-0002');
    $pdo->exec("UPDATE acc_purchase_lines SET quantity=5 WHERE purchase_doc_id=$doc2");
    sp_expect('record_changed', static fn () => ShellProposalWorkflow::transition($pdo, $checker, 'execute', $p2, 2, 'sptest-exec-000003'));
    if ($receipts() !== 1) {
        sp_fail('changed record was posted');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'reject', $p2, 2, 'sptest-reject-00001');

    // Every executable posting tool calls an existing domain method and stays behind approval.
    $executors = [
        'shell_confirm_sales_order' => ['OrderToCashDomain', 'confirmOrder'],
        'shell_reserve_sales_stock' => ['SalesDomain', 'reserveStock'],
        'shell_deliver_sales_stock' => ['SalesDomain', 'deliverStock'],
        'shell_post_sales_invoice' => ['AccountingPostingDomain', 'postCustomerInvoice'],
        'shell_validate_purchase_invoice' => ['ApPostingDomain', 'validateInvoice'],
        'shell_approve_purchase_invoice' => ['ApPostingDomain', 'approveInvoice'],
        'shell_post_purchase_invoice' => ['ApPostingDomain', 'postSupplierInvoice'],
        'shell_post_ar_receipt' => ['ArSettlementDomain', 'postReceipt'],
        'shell_post_ap_payment' => ['ApSettlementDomain', 'postPayment'],
        'shell_inventory_receipt' => ['InventoryDomain', 'createReceipt'],
        'shell_create_check' => ['AiToolRegistry', 'executeProposal'],
        'shell_p2p_approve_order' => ['PurchaseMatchingDomain', 'approveOrder'],
        'shell_p2p_submit_bill' => ['PurchaseMatchingDomain', 'submit'],
        'shell_p2p_approve_bill' => ['PurchaseMatchingDomain', 'approve'],
    ];
    foreach (ShellProposalWorkflow::SHELL_EXECUTE_TOOLS as $tool) {
        if ($tool === 'propose_master_data_operation') {
            continue;
        }
        if (!isset($executors[$tool]) || !ShellPostingDomain::has($tool) || !method_exists($executors[$tool][0], $executors[$tool][1])) {
            sp_fail("posting tool $tool is not backed by an existing domain method");
        }
        if (ShellPostingDomain::permissions($tool) === []) {
            sp_fail("posting tool $tool has no domain permission");
        }
    }
    foreach (array_keys(ShellPostingDomain::OPERATIONS) as $tool) {
        if (!in_array($tool, ShellProposalWorkflow::SHELL_EXECUTE_TOOLS, true)) {
            sp_fail("catalog tool $tool is missing from SHELL_EXECUTE_TOOLS");
        }
    }

    $pdo->prepare("INSERT INTO acc_parties (workspace_id,company_id,code,name,party_type,active,credit_limit,created_at,updated_at) VALUES (1,?,'C-T',?,'customer',1,0,NOW(),NOW())")->execute([$cid, $tag.' مشتری']);
    $customer = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_cash_accounts (workspace_id,company_id,account_kind,code,name,opening_balance,active,created_at,updated_at) VALUES (1,?,'cash','CASH-T',?,0,1,NOW(),NOW())")->execute([$cid, $tag.' صندوق']);
    $cash = (int) $pdo->lastInsertId();
    $checks = static fn (): int => $count("SELECT COUNT(*) FROM acc_checks WHERE company_id=$cid");
    $cashMoves = static fn (): int => $count("SELECT COUNT(*) FROM acc_cash_transactions WHERE company_id=$cid");

    InProcessKernel::useScope($maker);
    $sale = ShellFormDomain::save('draft', 'sales', 1, $cid, 1, [
        'party_id' => $customer, 'document_date' => date('Y-m-d'),
        'lines' => [['item_id' => $item, 'quantity' => 1, 'unit_price' => 2000, 'discount_amount' => 0, 'tax_percent' => 0]],
    ], null, 'sptest-sale-'.strtolower($tag));
    if ($pdo->query("SELECT workflow_status FROM acc_sales_docs WHERE id=$sale")->fetchColumn() !== 'draft') {
        sp_fail('sales draft was not stored as draft');
    }
    $saleProposal = ShellFormDomain::action('posting.propose', 'shell_confirm_sales_order', 1, $cid, 1, $sale, [])['id'];
    if ($pdo->query("SELECT workflow_status FROM acc_sales_docs WHERE id=$sale")->fetchColumn() !== 'draft') {
        sp_fail('sales proposal confirmed the order');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $saleProposal, 1, 'sptest-sale-approve');
    if ($pdo->query("SELECT workflow_status FROM acc_sales_docs WHERE id=$sale")->fetchColumn() !== 'draft') {
        sp_fail('approval alone confirmed the sales order');
    }
    $saleExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $saleProposal, 2, 'sptest-sale-exec01');
    $saleReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $saleProposal, 2, 'sptest-sale-exec01');
    if (($saleExec['executed'] ?? false) !== true || ($saleReplay['replay'] ?? false) !== true || $pdo->query("SELECT workflow_status FROM acc_sales_docs WHERE id=$sale")->fetchColumn() !== 'approved') {
        sp_fail('sales confirm did not execute once');
    }

    InProcessKernel::useScope($maker);
    $checkProposal = ShellFormDomain::action('posting.propose', 'shell_create_check', 1, $cid, 1, $cash, [
        'direction' => 'receivable', 'check_no' => $tag, 'amount' => 1500, 'due_date' => date('Y-m-d'), 'party_id' => $customer,
    ])['id'];
    if ($checks() !== 0 || $cashMoves() !== 0) {
        sp_fail('check proposal wrote a check or cash movement');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $checkProposal, 1, 'sptest-check-approve');
    if ($checks() !== 0 || $cashMoves() !== 0) {
        sp_fail('approval alone created a check');
    }
    $checkExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $checkProposal, 2, 'sptest-check-exec1');
    $checkReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $checkProposal, 3, 'sptest-check-exec2');
    if (($checkExec['executed'] ?? false) !== true || ($checkReplay['replay'] ?? false) !== true || $checks() !== 1 || $cashMoves() !== 0) {
        sp_fail('check execution was not idempotent or moved cash');
    }

    InProcessKernel::useScope($maker);
    $po = ShellFormDomain::save('draft', 'purchase', 1, $cid, 1, [
        'party_id' => $party, 'document_date' => date('Y-m-d'), 'doc_type' => 'purchase_order_goods',
        'lines' => [['item_id' => $item, 'quantity' => 2, 'unit_price' => 800, 'discount_amount' => 0]],
    ], null, 'sptest-po-'.strtolower($tag));
    if ($pdo->query("SELECT workflow_status FROM acc_purchase_docs WHERE id=$po")->fetchColumn() !== 'draft') {
        sp_fail('purchase order was not stored as draft');
    }
    $poProposal = ShellFormDomain::action('posting.propose', 'shell_p2p_approve_order', 1, $cid, 1, $po, [])['id'];
    if ($pdo->query("SELECT workflow_status FROM acc_purchase_docs WHERE id=$po")->fetchColumn() !== 'draft') {
        sp_fail('P2P order proposal approved the purchase order');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $poProposal, 1, 'sptest-po-approve1');
    if ($pdo->query("SELECT workflow_status FROM acc_purchase_docs WHERE id=$po")->fetchColumn() !== 'draft') {
        sp_fail('approval alone approved the purchase order');
    }
    $poExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $poProposal, 2, 'sptest-po-exec001');
    $poReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $poProposal, 2, 'sptest-po-exec001');
    if (($poExec['executed'] ?? false) !== true || ($poReplay['replay'] ?? false) !== true || $pdo->query("SELECT workflow_status FROM acc_purchase_docs WHERE id=$po")->fetchColumn() !== 'approved') {
        sp_fail('P2P order approval did not execute once');
    }

    InProcessKernel::useScope($maker);
    $poReceipt = ShellFormDomain::action('posting.propose', 'shell_inventory_receipt', 1, $cid, 1, $po, ['warehouse_id' => $warehouse])['id'];
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $poReceipt, 1, 'sptest-po-rcpt-ap');
    ShellProposalWorkflow::transition($pdo, $checker, 'execute', $poReceipt, 2, 'sptest-po-rcpt-ex');
    $bills = static fn (): int => $count("SELECT COUNT(*) FROM erp_p2p_vendor_bills WHERE company_id=$cid");
    InProcessKernel::useScope($maker);
    $billProposal = ShellFormDomain::action('posting.propose', 'shell_p2p_submit_bill', 1, $cid, 1, $po, [
        'invoice_no' => $tag.'-INV', 'invoice_date' => date('Y-m-d'),
    ])['id'];
    if ($bills() !== 0) {
        sp_fail('P2P bill proposal wrote a vendor bill');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $billProposal, 1, 'sptest-bill-appr');
    if ($bills() !== 0) {
        sp_fail('approval alone submitted a vendor bill');
    }
    $billExec = ShellProposalWorkflow::transition($pdo, $maker, 'execute', $billProposal, 2, 'sptest-bill-exec');
    $billReplay = ShellProposalWorkflow::transition($pdo, $maker, 'execute', $billProposal, 2, 'sptest-bill-exec');
    $billId = (int) $pdo->query("SELECT id FROM erp_p2p_vendor_bills WHERE company_id=$cid AND supplier_invoice_no=".$pdo->quote($tag.'-INV'))->fetchColumn();
    if (($billExec['executed'] ?? false) !== true || ($billReplay['replay'] ?? false) !== true || $bills() !== 1 || $billId < 1) {
        sp_fail('P2P bill submit was not idempotent');
    }
    $invoices = static fn (): int => $count("SELECT COUNT(*) FROM acc_purchase_docs WHERE company_id=$cid AND doc_type='purchase_invoice_goods'");
    $invoiceCount = $invoices();
    InProcessKernel::useScope($maker);
    $matchProposal = ShellFormDomain::action('posting.propose', 'shell_p2p_approve_bill', 1, $cid, 1, $billId, [])['id'];
    if ($invoices() !== $invoiceCount) {
        sp_fail('P2P match proposal created a purchase invoice');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $matchProposal, 1, 'sptest-match-appr');
    if ($invoices() !== $invoiceCount || $pdo->query("SELECT status FROM erp_p2p_vendor_bills WHERE id=$billId")->fetchColumn() !== 'pending') {
        sp_fail('approval alone matched the vendor bill');
    }
    sp_expect('permission_denied', static fn () => ShellProposalWorkflow::transition($pdo, $viewer, 'execute', $matchProposal, 2, 'sptest-match-view'));
    sp_expect('proposal_not_scoped', static fn () => ShellProposalWorkflow::transition($pdo, $scope(1, $otherCompany), 'execute', $matchProposal, 2, 'sptest-match-xco'));
    $matchExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $matchProposal, 2, 'sptest-match-exec');
    $matchReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $matchProposal, 3, 'sptest-match-rep');
    if (($matchExec['executed'] ?? false) !== true || ($matchReplay['replay'] ?? false) !== true || $invoices() !== $invoiceCount + 1 || $pdo->query("SELECT status FROM erp_p2p_vendor_bills WHERE id=$billId")->fetchColumn() !== 'matched') {
        sp_fail('P2P bill match did not execute once');
    }
    if ($cashMoves() !== 0) {
        sp_fail('P2P match moved cash');
    }

    // Voucher drafts have no posting method and stay blocked.
    sp_expect('shell_domain_not_in_slice', static function () use ($pdo, $checker, $cid): void {
        $pdo->prepare("INSERT INTO ai_action_proposals (workspace_id,company_id,job_id,tool_name,arguments_json,summary,risk_level,requires_approval,status,proposed_at,row_version) VALUES (1,?,0,'create_voucher_draft','{}','x','high',1,'approved',NOW(),1)")->execute([$cid]);
        ShellProposalWorkflow::transition($pdo, $checker, 'execute', (int) $pdo->lastInsertId(), 1, 'sptest-voucher-0001');
    });
} catch (Throwable $e) {
    $cleanup();
    InProcessKernel::clearScope();
    sp_fail($e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
}
$cleanup();
InProcessKernel::clearScope();
if ((int) $pdo->query("SELECT COUNT(*) FROM companies WHERE name LIKE 'SPTEST%'")->fetchColumn() !== 0) {
    sp_fail('fixture company was not removed');
}
echo "SHELL POSTING PROPOSAL TEST: PASS\n";
