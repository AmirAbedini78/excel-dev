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
    $cleanup = $GLOBALS['sp_test_cleanup'] ?? null;
    if ($cleanup instanceof Closure) {
        try {
            $cleanup();
        } catch (Throwable) {
        }
        InProcessKernel::clearScope();
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function sp_flush_modules(): void
{
    $ref = new ReflectionProperty(ModuleRegistry::class, 'cache');
    $ref->setAccessible(true);
    $ref->setValue(null, []);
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
$ids = ['company' => 0, 'checker' => 0, 'approver' => 0, 'viewer' => 0, 'role' => 0, 'docs' => [], 'production' => null, 'p2p' => null];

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
    foreach (['checker', 'approver', 'viewer'] as $who) {
        if ($ids[$who]) {
            $pdo->exec('DELETE FROM workspace_members WHERE user_id='.(int) $ids[$who]);
            $pdo->exec('DELETE FROM users WHERE id='.(int) $ids[$who]);
        }
    }
    if ($ids['role']) {
        $pdo->exec('DELETE FROM workspace_role_permissions WHERE role_id='.(int) $ids['role']);
        $pdo->exec('DELETE FROM workspace_roles WHERE id='.(int) $ids['role']);
    }
    if ($ids['production'] !== null) {
        $pdo->exec('UPDATE workspace_modules SET enabled='.(int) $ids['production'].' WHERE workspace_id=1 AND module_key=\'production\'');
    }
    if ($ids['p2p'] !== null) {
        $pdo->exec('UPDATE workspace_modules SET enabled='.(int) $ids['p2p'].' WHERE workspace_id=1 AND module_key=\'p2p\'');
    }
};
$GLOBALS['sp_test_cleanup'] = $cleanup;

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
    foreach (['checker' => $adminRole, 'approver' => $adminRole, 'viewer' => $ids['role']] as $who => $role) {
        $pdo->prepare("INSERT INTO users (name,email,status,is_platform_admin,role,created_at,updated_at) VALUES (?,?, 'active',0,'accountant',NOW(),NOW())")->execute([$tag.' '.$who, strtolower($tag).".$who@example.test"]);
        $ids[$who] = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO workspace_members (workspace_id,user_id,role_id,status) VALUES (1,?,?,'active')")->execute([$ids[$who], $role]);
    }

    $permissions = static fn (int $uid): array => array_column($pdo->query("SELECT p.permission_key FROM workspace_members m JOIN workspace_role_permissions rp ON rp.role_id=m.role_id JOIN workspace_permissions p ON p.id=rp.permission_id WHERE m.workspace_id=1 AND m.user_id=$uid")->fetchAll(), 'permission_key');
    $scope = static fn (int $uid, int $company): array => ['workspace_id' => 1, 'company_id' => $company, 'excel_user_id' => $uid, 'erpsmart_user_id' => 1, 'permissions' => $permissions($uid)];
    $maker = $scope(1, $cid);
    $checker = $scope($ids['checker'], $cid);
    $approver = $scope($ids['approver'], $cid);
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
        'shell_reverse_ar_receipt' => ['ArSettlementDomain', 'reverseReceipt'],
        'shell_allocate_ar_receipt' => ['ArSettlementDomain', 'allocate'],
        'shell_post_ap_payment' => ['ApSettlementDomain', 'postPayment'],
        'shell_allocate_ap_payment' => ['ApSettlementDomain', 'allocate'],
        'shell_reverse_ap_invoice' => ['ApPostingDomain', 'reversePostedInvoice'],
        'shell_inventory_receipt' => ['InventoryDomain', 'createReceipt'],
        'shell_create_check' => ['AiToolRegistry', 'executeProposal'],
        'shell_transition_check' => ['TreasuryDomain', 'transitionCheck'],
        'shell_reverse_inventory_movement' => ['InventoryDomain', 'reverseMovement'],
        'shell_p2p_approve_order' => ['PurchaseMatchingDomain', 'approveOrder'],
        'shell_p2p_submit_bill' => ['PurchaseMatchingDomain', 'submit'],
        'shell_p2p_approve_bill' => ['PurchaseMatchingDomain', 'approve'],
        'shell_p2p_reject_bill' => ['PurchaseMatchingDomain', 'reject'],
        'shell_p2p_amend_bill' => ['PurchaseMatchingDomain', 'amend'],
        'shell_mf_approve_order' => ['ManufacturingExecutionDomain', 'approveOrder'],
        'shell_mf_release_order' => ['ManufacturingExecutionDomain', 'releaseOrder'],
        'shell_mf_issue_materials' => ['ManufacturingExecutionDomain', 'issueMaterials'],
        'shell_mf_record_qc' => ['ManufacturingExecutionDomain', 'recordQc'],
        'shell_mf_record_scrap' => ['ManufacturingExecutionDomain', 'recordScrap'],
        'shell_mf_receive_fg' => ['ManufacturingExecutionDomain', 'receiveFinishedGoods'],
        'shell_mf_close_order' => ['ManufacturingExecutionDomain', 'closeOrder'],
        'shell_mf_record_work_op' => ['ManufacturingExecutionDomain', 'recordWorkOp'],
        'shell_approve_bom' => ['ProductionDomain', 'approveBom'],
        'shell_post_voucher' => ['VoucherDomain', 'postDraft'],
        'shell_close_fiscal_year' => ['FiscalYearDomain', 'close'],
    ];
    $shellDraftExecuteTools = ['create_sales_invoice_draft', 'create_voucher_draft'];
    foreach (ShellProposalWorkflow::SHELL_EXECUTE_TOOLS as $tool) {
        if ($tool === 'propose_master_data_operation' || in_array($tool, $shellDraftExecuteTools, true)) {
            continue;
        }
        if (!isset($executors[$tool]) || !ShellPostingDomain::has($tool) || !method_exists($executors[$tool][0], $executors[$tool][1])) {
            sp_fail("posting tool $tool is not backed by an existing domain method");
        }
        if (ShellPostingDomain::permissions($tool) === []) {
            sp_fail("posting tool $tool has no domain permission");
        }
    }
    foreach ($shellDraftExecuteTools as $draftTool) {
        if (!in_array($draftTool, ShellProposalWorkflow::SHELL_EXECUTE_TOOLS, true)) {
            sp_fail("draft execute tool $draftTool is missing from SHELL_EXECUTE_TOOLS");
        }
        if (array_key_exists($draftTool, ShellPostingDomain::OPERATIONS)) {
            sp_fail("draft execute tool $draftTool must not be in ShellPostingDomain::OPERATIONS");
        }
        if (ShellPostingDomain::has($draftTool)) {
            sp_fail("draft execute tool $draftTool must not be a ShellPostingDomain operation");
        }
        if (ShellProposalWorkflow::executePermissions($draftTool) === []) {
            sp_fail("draft execute tool $draftTool has no execute permissions");
        }
    }
    foreach (array_keys(ShellPostingDomain::OPERATIONS) as $tool) {
        if (!in_array($tool, ShellProposalWorkflow::SHELL_EXECUTE_TOOLS, true)) {
            sp_fail("catalog tool $tool is missing from SHELL_EXECUTE_TOOLS");
        }
    }

    $pdo->prepare("INSERT INTO acc_parties (workspace_id,company_id,code,name,party_type,active,credit_limit,created_at,updated_at) VALUES (1,?,'C-T',?,'customer',1,0,NOW(),NOW())")->execute([$cid, $tag.' مشتری']);
    $customer = (int) $pdo->lastInsertId();
    $salesDocsForDraft = static fn (): int => $count("SELECT COUNT(*) FROM acc_sales_docs WHERE company_id=$cid");
    $salesBeforeDraft = $salesDocsForDraft();
    $moveBeforeDraft = $movements();
    $rcptBeforeDraft = $receipts();
    InProcessKernel::useScope($maker);
    $draftSalesArgs = [
        'party_id' => $customer,
        'document_date' => date('Y-m-d'),
        'lines' => [['item_id' => $item, 'quantity' => 1, 'unit_price' => 500, 'discount_amount' => 0, 'tax_percent' => 0]],
    ];
    $draftSalesProposal = AiToolRegistry::storeProposal(1, $cid, 0, 'create_sales_invoice_draft', $draftSalesArgs, '', 'sptest-draft-sale-'.strtolower($tag));
    if ($salesDocsForDraft() !== $salesBeforeDraft || $movements() !== $moveBeforeDraft || $receipts() !== $rcptBeforeDraft) {
        sp_fail('draft sales proposal row wrote stock or sales');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $draftSalesProposal, 1, 'sptest-draft-sale-ap');
    if ($salesDocsForDraft() !== $salesBeforeDraft || $movements() !== $moveBeforeDraft || $receipts() !== $rcptBeforeDraft) {
        sp_fail('draft sales approval wrote stock, GL, or cash');
    }
    $draftSalesExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $draftSalesProposal, 2, 'sptest-draft-sale-ex');
    if (($draftSalesExec['executed'] ?? false) !== true || $salesDocsForDraft() !== $salesBeforeDraft + 1
        || $movements() !== $moveBeforeDraft || $receipts() !== $rcptBeforeDraft) {
        sp_fail('draft sales execute must create a single sales draft only');
    }
    if ($pdo->query("SELECT workflow_status FROM acc_sales_docs WHERE company_id=$cid ORDER BY id DESC LIMIT 1")->fetchColumn() !== 'draft') {
        sp_fail('draft sales execute must not confirm or post the invoice');
    }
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
    InProcessKernel::useScope($maker);
    $rejectProposal = ShellFormDomain::action('posting.propose', 'shell_p2p_reject_bill', 1, $cid, 1, $billId, [
        'reason' => 'رد آزمایشی صورتحساب برای اصلاح',
    ])['id'];
    if ($pdo->query("SELECT status FROM erp_p2p_vendor_bills WHERE id=$billId")->fetchColumn() !== 'pending') {
        sp_fail('P2P reject proposal changed the vendor bill');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $rejectProposal, 1, 'sptest-rej-appr');
    if ($pdo->query("SELECT status FROM erp_p2p_vendor_bills WHERE id=$billId")->fetchColumn() !== 'pending') {
        sp_fail('approval alone rejected the vendor bill');
    }
    sp_expect('درخواست‌کننده نمی‌تواند درخواست خودش را رد کند', static fn () => ShellProposalWorkflow::transition($pdo, $maker, 'execute', $rejectProposal, 2, 'sptest-rej-maker'));
    $rejectExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $rejectProposal, 2, 'sptest-rej-exec');
    $rejectReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $rejectProposal, 3, 'sptest-rej-rep');
    if (($rejectExec['executed'] ?? false) !== true || ($rejectReplay['replay'] ?? false) !== true || $pdo->query("SELECT status FROM erp_p2p_vendor_bills WHERE id=$billId")->fetchColumn() !== 'rejected') {
        sp_fail('P2P bill reject did not execute once');
    }
    InProcessKernel::useScope($maker);
    $amendDate = date('Y-m-d', strtotime('-1 day'));
    $amendProposal = ShellFormDomain::action('posting.propose', 'shell_p2p_amend_bill', 1, $cid, 1, $billId, [
        'invoice_date' => $amendDate, 'amend_note' => 'اصلاح تاریخ پس از رد آزمایشی',
    ])['id'];
    if ($pdo->query("SELECT status FROM erp_p2p_vendor_bills WHERE id=$billId")->fetchColumn() !== 'rejected') {
        sp_fail('P2P amend proposal changed the rejected bill');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $amendProposal, 1, 'sptest-amd-appr');
    if ($pdo->query("SELECT status FROM erp_p2p_vendor_bills WHERE id=$billId")->fetchColumn() !== 'rejected') {
        sp_fail('approval alone amended the vendor bill');
    }
    $amendExec = ShellProposalWorkflow::transition($pdo, $maker, 'execute', $amendProposal, 2, 'sptest-amd-exec');
    $amendReplay = ShellProposalWorkflow::transition($pdo, $maker, 'execute', $amendProposal, 2, 'sptest-amd-exec');
    $amended = $pdo->query("SELECT status,revision,invoice_date FROM erp_p2p_vendor_bills WHERE id=$billId")->fetch(PDO::FETCH_ASSOC);
    if (($amendExec['executed'] ?? false) !== true || ($amendReplay['replay'] ?? false) !== true || ($amended['status'] ?? '') !== 'pending' || (int) ($amended['revision'] ?? 0) !== 2 || ($amended['invoice_date'] ?? '') !== $amendDate) {
        sp_fail('P2P bill amend did not execute once');
    }
    $p2pRow = $pdo->query("SELECT enabled FROM workspace_modules WHERE workspace_id=1 AND module_key='p2p'")->fetch(PDO::FETCH_ASSOC);
    if ($p2pRow === false) {
        sp_fail('p2p workspace_modules row missing');
    }
    $ids['p2p'] = (int) $p2pRow['enabled'];
    $pdo->exec("UPDATE workspace_modules SET enabled=1 WHERE workspace_id=1 AND module_key='p2p'");
    sp_flush_modules();
    InProcessKernel::useScope($maker);
    PurchaseMatchingDomain::readPolicy(1, $cid);
    ShellFormDomain::action('p2p.policy', 'erp_p2p_company_policy', 1, $cid, 1, $cid, [
        'enforce_goods_match' => 0, 'allow_service_manual' => 1,
    ]);
    $afterPolicy = PurchaseMatchingDomain::readPolicy(1, $cid);
    if ((int) $afterPolicy['enforce_goods_match'] !== 0 || (int) $afterPolicy['allow_service_manual'] !== 1) {
        sp_fail('P2P policy save did not persist');
    }
    ShellFormDomain::action('p2p.policy', 'erp_p2p_company_policy', 1, $cid, 1, $cid, [
        'enforce_goods_match' => 1, 'allow_service_manual' => 1,
    ]);
    InProcessKernel::useScope($viewer);
    sp_expect('permission_denied', static fn () => ShellFormDomain::action('p2p.policy', 'erp_p2p_company_policy', 1, $cid, $ids['viewer'], $cid, [
        'enforce_goods_match' => 0, 'allow_service_manual' => 0,
    ]));
    $pdo->exec('UPDATE workspace_modules SET enabled='.(int) $ids['p2p'].' WHERE workspace_id=1 AND module_key=\'p2p\'');
    sp_flush_modules();
    InProcessKernel::useScope($maker);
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

    $productionRow = $pdo->query("SELECT enabled FROM workspace_modules WHERE workspace_id=1 AND module_key='production'")->fetch(PDO::FETCH_ASSOC);
    if ($productionRow === false) {
        sp_fail('production workspace_modules row missing');
    }
    $ids['production'] = (int) $productionRow['enabled'];
    $pdo->exec("UPDATE workspace_modules SET enabled=1 WHERE workspace_id=1 AND module_key='production'");
    sp_flush_modules();
    $pdo->prepare("INSERT INTO acc_items (workspace_id,company_id,code,name,item_type,purchase_price_1,active,created_at,updated_at) VALUES (1,?,'SKU-A',?,'goods',0,1,NOW(),NOW())")->execute([$cid, $tag.' جزء الف']);
    $compA = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_items (workspace_id,company_id,code,name,item_type,purchase_price_1,active,created_at,updated_at) VALUES (1,?,'SKU-B',?,'goods',0,1,NOW(),NOW())")->execute([$cid, $tag.' جزء ب']);
    $compB = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_items (workspace_id,company_id,code,name,item_type,purchase_price_1,active,created_at,updated_at) VALUES (1,?,'SKU-FG',?,'goods',0,1,NOW(),NOW())")->execute([$cid, $tag.' ساخته']);
    $fgItem = (int) $pdo->lastInsertId();
    InProcessKernel::useScope($maker);
    $compDoc = ShellFormDomain::save('draft', 'purchase', 1, $cid, 1, [
        'party_id' => $party, 'document_date' => date('Y-m-d'), 'doc_type' => 'purchase_invoice_goods',
        'lines' => [
            ['item_id' => $compA, 'quantity' => 2, 'unit_price' => 100, 'discount_amount' => 0],
            ['item_id' => $compB, 'quantity' => 2, 'unit_price' => 100, 'discount_amount' => 0],
        ],
    ], null, 'sptest-mf-po-'.strtolower($tag));
    $compReceipt = ShellFormDomain::action('posting.propose', 'shell_inventory_receipt', 1, $cid, 1, $compDoc, ['warehouse_id' => $warehouse])['id'];
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $compReceipt, 1, 'sptest-mf-rcpt-ap');
    ShellProposalWorkflow::transition($pdo, $checker, 'execute', $compReceipt, 2, 'sptest-mf-rcpt-ex');
    InProcessKernel::useScope($maker);
    $bom = ShellFormDomain::save('draft', 'bom', 1, $cid, 1, [
        'code' => 'BOM-'.substr($tag, -6), 'output_item_id' => $fgItem, 'output_qty' => 1,
        'lines' => [
            ['component_item_id' => $compA, 'quantity_per' => 1, 'scrap_percent' => 0],
            ['component_item_id' => $compB, 'quantity_per' => 1, 'scrap_percent' => 0],
        ],
    ], null, 'sptest-mf-bom-'.strtolower($tag));
    InProcessKernel::useScope($maker);
    sp_expect('invalid_action', static fn () => ShellFormDomain::action('bom.approve', 'erp_production_boms', 1, $cid, 1, $bom, []));
    $bomProposal = ShellFormDomain::action('posting.propose', 'shell_approve_bom', 1, $cid, 1, $bom, [])['id'];
    if ($pdo->query("SELECT status FROM erp_production_boms WHERE id=$bom")->fetchColumn() !== 'draft') {
        sp_fail('BOM proposal approved the formula');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $bomProposal, 1, 'sptest-bom-appr01');
    if ($pdo->query("SELECT status FROM erp_production_boms WHERE id=$bom")->fetchColumn() !== 'draft') {
        sp_fail('approval alone approved the BOM');
    }
    sp_expect('production_bom_maker_checker_violation', static fn () => ShellProposalWorkflow::transition($pdo, $maker, 'execute', $bomProposal, 2, 'sptest-bom-maker1'));
    if ($pdo->query("SELECT status FROM erp_production_boms WHERE id=$bom")->fetchColumn() !== 'draft') {
        sp_fail('maker execute approved the BOM');
    }
    sp_expect('permission_denied', static fn () => ShellProposalWorkflow::transition($pdo, $viewer, 'execute', $bomProposal, 2, 'sptest-bom-view01'));
    sp_expect('proposal_not_scoped', static fn () => ShellProposalWorkflow::transition($pdo, $scope(1, $otherCompany), 'execute', $bomProposal, 2, 'sptest-bom-xco001'));
    $bomExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $bomProposal, 2, 'sptest-bom-exec01');
    $bomReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $bomProposal, 2, 'sptest-bom-exec01');
    if (($bomExec['executed'] ?? false) !== true || ($bomReplay['replay'] ?? false) !== true || $pdo->query("SELECT status FROM erp_production_boms WHERE id=$bom")->fetchColumn() !== 'approved') {
        sp_fail('BOM approve did not execute once');
    }
    InProcessKernel::useScope($maker);
    $order = ShellFormDomain::save('draft', 'mf_order', 1, $cid, 1, [
        'bom_id' => $bom, 'raw_warehouse_id' => $warehouse, 'fg_warehouse_id' => $warehouse, 'planned_qty' => 1, 'notes' => $tag,
    ], null, 'sptest-mf-ord-'.strtolower($tag));
    $mfStatus = static fn (): string => (string) $pdo->query("SELECT status FROM erp_mf_production_orders WHERE id=$order")->fetchColumn();
    $run = static function (string $tool, int $record, array $input, string $approveKey, string $execKey, ?array $actor = null) use ($pdo, $maker, $checker, $cid): array {
        InProcessKernel::useScope($maker);
        $proposal = ShellFormDomain::action('posting.propose', $tool, 1, $cid, 1, $record, $input)['id'];
        ShellProposalWorkflow::transition($pdo, $checker, 'approve', $proposal, 1, $approveKey);
        $who = $actor ?? $checker;

        return ShellProposalWorkflow::transition($pdo, $who, 'execute', $proposal, 2, $execKey) + ['proposal' => $proposal];
    };
    InProcessKernel::useScope($maker);
    $approveProposal = ShellFormDomain::action('posting.propose', 'shell_mf_approve_order', 1, $cid, 1, $order, [])['id'];
    if ($mfStatus() !== 'draft') {
        sp_fail('MF approve proposal changed the order');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $approveProposal, 1, 'sptest-mf-appr-ok');
    if ($mfStatus() !== 'draft') {
        sp_fail('approval alone approved the production order');
    }
    $approveExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $approveProposal, 2, 'sptest-mf-appr-ex');
    $approveReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $approveProposal, 2, 'sptest-mf-appr-ex');
    if (($approveExec['executed'] ?? false) !== true || ($approveReplay['replay'] ?? false) !== true || $mfStatus() !== 'approved') {
        sp_fail('MF order approval did not execute once');
    }
    $reserved = static fn (): int => $count("SELECT COUNT(*) FROM acc_inventory_reservations WHERE company_id=$cid");
    InProcessKernel::useScope($maker);
    $releaseProposal = ShellFormDomain::action('posting.propose', 'shell_mf_release_order', 1, $cid, 1, $order, [])['id'];
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $releaseProposal, 1, 'sptest-mf-rel-ap');
    if ($mfStatus() !== 'approved' || $reserved() !== 0) {
        sp_fail('approval alone released the production order');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'execute', $releaseProposal, 2, 'sptest-mf-rel-ex');
    if ($mfStatus() !== 'released' || $reserved() < 1) {
        sp_fail('MF release did not reserve components');
    }
    $outMoves = static fn (): int => $count("SELECT COUNT(*) FROM acc_stock_movements WHERE company_id=$cid AND direction='out'");
    InProcessKernel::useScope($maker);
    $issueProposal = ShellFormDomain::action('posting.propose', 'shell_mf_issue_materials', 1, $cid, 1, $order, [])['id'];
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $issueProposal, 1, 'sptest-mf-iss-ap');
    if ($outMoves() !== 0 || $mfStatus() !== 'released') {
        sp_fail('approval alone issued production materials');
    }
    sp_expect('permission_denied', static fn () => ShellProposalWorkflow::transition($pdo, $viewer, 'execute', $issueProposal, 2, 'sptest-mf-iss-vw'));
    sp_expect('proposal_not_scoped', static fn () => ShellProposalWorkflow::transition($pdo, $scope(1, $otherCompany), 'execute', $issueProposal, 2, 'sptest-mf-iss-xo'));
    $issueExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $issueProposal, 2, 'sptest-mf-iss-ex');
    $issueReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $issueProposal, 2, 'sptest-mf-iss-ex');
    if (($issueExec['executed'] ?? false) !== true || ($issueReplay['replay'] ?? false) !== true || $outMoves() !== 2 || $mfStatus() !== 'in_progress') {
        sp_fail('MF material issue did not execute once');
    }
    $workOps = static fn (): int => $count("SELECT COUNT(*) FROM erp_mf_work_ops WHERE company_id=$cid");
    InProcessKernel::useScope($maker);
    $workProposal = ShellFormDomain::action('posting.propose', 'shell_mf_record_work_op', 1, $cid, 1, $order, [
        'op_type' => 'work', 'minutes' => 12, 'output_qty' => 0, 'notes' => $tag,
    ])['id'];
    if ($workOps() !== 0) {
        sp_fail('work-op proposal recorded shop-floor evidence');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $workProposal, 1, 'sptest-mf-wop-ap');
    if ($workOps() !== 0) {
        sp_fail('approval alone recorded a work op');
    }
    sp_expect('permission_denied', static fn () => ShellProposalWorkflow::transition($pdo, $viewer, 'execute', $workProposal, 2, 'sptest-mf-wop-vw'));
    sp_expect('proposal_not_scoped', static fn () => ShellProposalWorkflow::transition($pdo, $scope(1, $otherCompany), 'execute', $workProposal, 2, 'sptest-mf-wop-xo'));
    $workExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $workProposal, 2, 'sptest-mf-wop-ex');
    $workReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $workProposal, 2, 'sptest-mf-wop-ex');
    if (($workExec['executed'] ?? false) !== true || ($workReplay['replay'] ?? false) !== true || $workOps() !== 1) {
        sp_fail('MF work-op did not execute once');
    }
    $workAgain = ManufacturingExecutionDomain::recordWorkOp(1, $cid, $ids['checker'], $order, [
        'op_type' => 'work', 'minutes' => 12, 'output_qty' => 0, 'notes' => $tag,
    ], hash('sha256', 'shell-post:1:'.$cid.':'.$workProposal.':shell_mf_record_work_op:'.$order));
    if (($workAgain['replay'] ?? false) !== true || $workOps() !== 1) {
        sp_fail('MF work-op replay recorded a second event');
    }
    $qcCount = static fn (): int => $count("SELECT COUNT(*) FROM erp_mf_qc_events WHERE company_id=$cid");
    InProcessKernel::useScope($maker);
    $qcProposal = ShellFormDomain::action('posting.propose', 'shell_mf_record_qc', 1, $cid, 1, $order, ['decision' => 'accept', 'quantity' => 1])['id'];
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $qcProposal, 1, 'sptest-mf-qc-appr');
    if ($qcCount() !== 0) {
        sp_fail('approval alone recorded QC');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'execute', $qcProposal, 2, 'sptest-mf-qc-exec');
    if ($qcCount() !== 1 || $mfStatus() !== 'qc') {
        sp_fail('MF QC did not execute');
    }
    $qcRow = $pdo->query("SELECT * FROM ai_action_proposals WHERE id=$qcProposal")->fetch();
    sp_expect('record_changed', static fn () => ShellPostingDomain::prepare($qcRow));
    ShellPostingDomain::prepare($qcRow, true);
    $qcAgain = ManufacturingExecutionDomain::recordQc(1, $cid, $ids['checker'], $order, 'accept', 1, '', hash('sha256', 'shell-post:1:'.$cid.':'.$qcProposal.':shell_mf_record_qc:'.$order));
    if (($qcAgain['replay'] ?? false) !== true || $qcCount() !== 1) {
        sp_fail('MF QC replay recorded a second event');
    }
    InProcessKernel::useScope($maker);
    $scrapProposal = ShellFormDomain::action('posting.propose', 'shell_mf_record_scrap', 1, $cid, 1, $order, ['quantity' => 0.1, 'reason' => $tag])['id'];
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $scrapProposal, 1, 'sptest-mf-scp-ap');
    if ((int) $pdo->query("SELECT COUNT(*) FROM erp_mf_scrap_events WHERE company_id=$cid")->fetchColumn() !== 0) {
        sp_fail('approval alone recorded scrap');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'execute', $scrapProposal, 2, 'sptest-mf-scp-ex');
    if ((int) $pdo->query("SELECT COUNT(*) FROM erp_mf_scrap_events WHERE company_id=$cid")->fetchColumn() !== 1) {
        sp_fail('MF scrap did not execute');
    }
    $scrapAgain = ManufacturingExecutionDomain::recordScrap(1, $cid, $ids['checker'], $order, ['quantity' => 0.1, 'reason' => $tag], hash('sha256', 'shell-post:1:'.$cid.':'.$scrapProposal.':shell_mf_record_scrap:'.$order));
    if (($scrapAgain['replay'] ?? false) !== true || (int) $pdo->query("SELECT COUNT(*) FROM erp_mf_scrap_events WHERE company_id=$cid")->fetchColumn() !== 1) {
        sp_fail('MF scrap replay recorded a second event');
    }
    $fgIn = static fn (): float => (float) $pdo->query("SELECT COALESCE(SUM(quantity),0) FROM acc_stock_movements WHERE company_id=$cid AND item_id=$fgItem AND direction='in'")->fetchColumn();
    InProcessKernel::useScope($maker);
    $fgProposal = ShellFormDomain::action('posting.propose', 'shell_mf_receive_fg', 1, $cid, 1, $order, ['quantity' => 1])['id'];
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $fgProposal, 1, 'sptest-mf-fg-appr');
    if ($fgIn() !== 0.0) {
        sp_fail('approval alone received finished goods');
    }
    $fgExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $fgProposal, 2, 'sptest-mf-fg-exec');
    $fgReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $fgProposal, 2, 'sptest-mf-fg-exec');
    if (($fgExec['executed'] ?? false) !== true || ($fgReplay['replay'] ?? false) !== true || $fgIn() !== 1.0 || $mfStatus() !== 'finished') {
        sp_fail('MF finished-goods receipt did not execute once');
    }
    $fgRow = $pdo->query("SELECT * FROM ai_action_proposals WHERE id=$fgProposal")->fetch();
    sp_expect('record_changed', static fn () => ShellPostingDomain::prepare($fgRow));
    ShellPostingDomain::prepare($fgRow, true);
    $run('shell_mf_close_order', $order, [], 'sptest-mf-cls-ap', 'sptest-mf-cls-ex');
    if ($mfStatus() !== 'closed') {
        sp_fail('MF close did not execute');
    }
    if ($cashMoves() !== 0) {
        sp_fail('manufacturing proposals moved cash');
    }

    $pdo->prepare("INSERT INTO acc_accounts (workspace_id,company_id,code,name,account_type,nature,allow_posting,active,created_at,updated_at) VALUES
        (1,?,'1101','دریافتنی','asset','debit',1,1,NOW(),NOW()),
        (1,?,'1102','نقد','asset','debit',1,1,NOW(),NOW()),
        (1,?,'2101','پرداختنی','liability','credit',1,1,NOW(),NOW()),
        (1,?,'4101','درآمد','income','credit',1,1,NOW(),NOW()),
        (1,?,'5101','خرید','expense','debit',1,1,NOW(),NOW())")->execute([$cid, $cid, $cid, $cid, $cid]);
    $acc = static fn (string $code): int => (int) $pdo->query("SELECT id FROM acc_accounts WHERE company_id=$cid AND code=".$pdo->quote($code))->fetchColumn();
    InProcessKernel::useScope($maker);
    AccountingPostingDomain::setCompanyMap(1, $cid, 1, ['receivable_account_id' => $acc('1101'), 'revenue_account_id' => $acc('4101')]);
    ApPostingDomain::setCompanyMap(1, $cid, 1, ['payable_account_id' => $acc('2101'), 'purchase_account_id' => $acc('5101')]);
    ArSettlementDomain::setCashAccountGl(1, $cid, 1, $cash, $acc('1102'));

    $draftVouchersBefore = $count("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid");
    InProcessKernel::useScope($maker);
    $draftVoucherArgs = [
        'voucher_date' => date('Y-m-d'),
        'description' => $tag.' ai draft',
        'lines' => [
            ['account_id' => $acc('1101'), 'debit' => 50, 'credit' => 0],
            ['account_id' => $acc('4101'), 'debit' => 0, 'credit' => 50],
        ],
    ];
    $draftVoucherProposal = AiToolRegistry::storeProposal(1, $cid, 0, 'create_voucher_draft', $draftVoucherArgs, '', 'sptest-draft-vch-'.strtolower($tag));
    if ($count("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid") !== $draftVouchersBefore || $cashMoves() !== 0) {
        sp_fail('draft voucher proposal row wrote GL or cash');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $draftVoucherProposal, 1, 'sptest-draft-vch-ap');
    if ($count("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid") !== $draftVouchersBefore || $cashMoves() !== 0) {
        sp_fail('draft voucher approval wrote GL or cash');
    }
    $draftVoucherExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $draftVoucherProposal, 2, 'sptest-draft-vch-ex');
    if (($draftVoucherExec['executed'] ?? false) !== true || $count("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid") !== $draftVouchersBefore + 1 || $cashMoves() !== 0) {
        sp_fail('draft voucher execute must create one draft voucher only');
    }
    $draftVoucherId = (int) ($draftVoucherExec['domain_result']['id'] ?? 0);
    if ($pdo->query("SELECT status FROM acc_vouchers WHERE id=$draftVoucherId")->fetchColumn() !== 'draft') {
        sp_fail('draft voucher execute must not post the voucher');
    }
    VoucherDomain::deleteDraft(1, $cid, 1, $draftVoucherId);

    InProcessKernel::useScope($maker);
    $receipt = ShellFormDomain::save('draft', 'ar_receipt', 1, $cid, 1, [
        'party_id' => $customer, 'cash_account_id' => $cash, 'payment_method' => 'bank_transfer',
        'receipt_date' => date('Y-m-d'), 'amount' => 2500, 'description' => $tag,
    ], null, 'sptest-ar-'.strtolower($tag));
    sp_expect('وضعیت یا نوع این رکورد', static fn () => ShellFormDomain::action('posting.propose', 'shell_post_ar_receipt', 1, $cid, 1, $receipt, []));
    InProcessKernel::useScope($checker);
    ShellFormDomain::action('treasury.ar_receipt_confirm', 'erp_ar_receipts', 1, $cid, $ids['checker'], $receipt, []);
    if ($pdo->query("SELECT status FROM erp_ar_receipts WHERE id=$receipt")->fetchColumn() !== 'approved' || $cashMoves() !== 0) {
        sp_fail('AR receipt confirm posted the ledger');
    }
    InProcessKernel::useScope($maker);
    $receiptProposal = ShellFormDomain::action('posting.propose', 'shell_post_ar_receipt', 1, $cid, 1, $receipt, [])['id'];
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $receiptProposal, 1, 'sptest-ar-post-ap');
    if ($pdo->query("SELECT status FROM erp_ar_receipts WHERE id=$receipt")->fetchColumn() !== 'approved' || $cashMoves() !== 0) {
        sp_fail('approval alone posted the AR receipt');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'execute', $receiptProposal, 2, 'sptest-ar-post-ex');
    if ($pdo->query("SELECT status FROM erp_ar_receipts WHERE id=$receipt")->fetchColumn() !== 'posted' || $cashMoves() !== 1) {
        sp_fail('AR receipt post did not execute');
    }
    $vouchers = static fn (): int => $count("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid");
    $postedVouchers = $vouchers();
    InProcessKernel::useScope($maker);
    $revReceipt = ShellFormDomain::action('posting.propose', 'shell_reverse_ar_receipt', 1, $cid, 1, $receipt, ['reversal_date' => date('Y-m-d')])['id'];
    if ($pdo->query("SELECT status FROM erp_ar_receipts WHERE id=$receipt")->fetchColumn() !== 'posted' || $cashMoves() !== 1 || $vouchers() !== $postedVouchers) {
        sp_fail('AR reverse proposal changed the posted receipt');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $revReceipt, 1, 'sptest-ar-rev-ap');
    if ($pdo->query("SELECT status FROM erp_ar_receipts WHERE id=$receipt")->fetchColumn() !== 'posted' || $cashMoves() !== 1) {
        sp_fail('approval alone reversed the AR receipt');
    }
    sp_expect('permission_denied', static fn () => ShellProposalWorkflow::transition($pdo, $viewer, 'execute', $revReceipt, 2, 'sptest-ar-rev-vw'));
    sp_expect('proposal_not_scoped', static fn () => ShellProposalWorkflow::transition($pdo, $scope(1, $otherCompany), 'execute', $revReceipt, 2, 'sptest-ar-rev-xo'));
    $revExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $revReceipt, 2, 'sptest-ar-rev-ex');
    $revReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $revReceipt, 2, 'sptest-ar-rev-ex');
    $revRepeat = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $revReceipt, 3, 'sptest-ar-rev-rp');
    if (($revExec['executed'] ?? false) !== true || ($revReplay['replay'] ?? false) !== true || ($revRepeat['replay'] ?? false) !== true
        || $pdo->query("SELECT status FROM erp_ar_receipts WHERE id=$receipt")->fetchColumn() !== 'reversed'
        || $cashMoves() !== 2 || $vouchers() !== $postedVouchers + 1) {
        sp_fail('AR receipt reverse did not execute once');
    }

    $invoiceId = (int) $pdo->query("SELECT id FROM acc_purchase_docs WHERE company_id=$cid AND doc_type='purchase_invoice_goods' ORDER BY id DESC LIMIT 1")->fetchColumn();
    if ($invoiceId < 1) {
        sp_fail('matched purchase invoice missing');
    }
    InProcessKernel::useScope($maker);
    $valProposal = ShellFormDomain::action('posting.propose', 'shell_validate_purchase_invoice', 1, $cid, 1, $invoiceId, [])['id'];
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $valProposal, 1, 'sptest-ap-val-ap');
    ShellProposalWorkflow::transition($pdo, $checker, 'execute', $valProposal, 2, 'sptest-ap-val-ex');
    InProcessKernel::useScope($maker);
    $apprProposal = ShellFormDomain::action('posting.propose', 'shell_approve_purchase_invoice', 1, $cid, 1, $invoiceId, [])['id'];
    ShellProposalWorkflow::transition($pdo, $approver, 'approve', $apprProposal, 1, 'sptest-ap-apr-ap');
    ShellProposalWorkflow::transition($pdo, $approver, 'execute', $apprProposal, 2, 'sptest-ap-apr-ex');
    InProcessKernel::useScope($maker);
    $postInv = ShellFormDomain::action('posting.propose', 'shell_post_purchase_invoice', 1, $cid, 1, $invoiceId, [])['id'];
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $postInv, 1, 'sptest-ap-pst-ap');
    ShellProposalWorkflow::transition($pdo, $checker, 'execute', $postInv, 2, 'sptest-ap-pst-ex');
    if (ApPostingDomain::workflowStatus(1, $cid, $invoiceId)['status'] !== 'posted') {
        sp_fail('purchase invoice was not posted');
    }
    $postedVouchers = $vouchers();
    InProcessKernel::useScope($maker);
    $revInv = ShellFormDomain::action('posting.propose', 'shell_reverse_ap_invoice', 1, $cid, 1, $invoiceId, ['reversal_date' => date('Y-m-d')])['id'];
    if (ApPostingDomain::workflowStatus(1, $cid, $invoiceId)['status'] !== 'posted' || $vouchers() !== $postedVouchers) {
        sp_fail('AP reverse proposal changed the posted invoice');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $revInv, 1, 'sptest-ap-rev-ap');
    if (ApPostingDomain::workflowStatus(1, $cid, $invoiceId)['status'] !== 'posted' || $vouchers() !== $postedVouchers) {
        sp_fail('approval alone reversed the purchase invoice');
    }
    sp_expect('permission_denied', static fn () => ShellProposalWorkflow::transition($pdo, $viewer, 'execute', $revInv, 2, 'sptest-ap-rev-vw'));
    sp_expect('proposal_not_scoped', static fn () => ShellProposalWorkflow::transition($pdo, $scope(1, $otherCompany), 'execute', $revInv, 2, 'sptest-ap-rev-xo'));
    $apRevExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $revInv, 2, 'sptest-ap-rev-ex');
    $apRevReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $revInv, 2, 'sptest-ap-rev-ex');
    $apRevRepeat = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $revInv, 3, 'sptest-ap-rev-rp');
    if (($apRevExec['executed'] ?? false) !== true || ($apRevReplay['replay'] ?? false) !== true || ($apRevRepeat['replay'] ?? false) !== true
        || ApPostingDomain::workflowStatus(1, $cid, $invoiceId)['status'] !== 'reversed'
        || $vouchers() !== $postedVouchers + 1) {
        sp_fail('AP invoice reverse did not execute once');
    }

    InProcessKernel::useScope($maker);
    sp_expect('سند حسابداری بالانس نیست', static fn () => ShellFormDomain::save('draft', 'voucher', 1, $cid, 1, [
        'voucher_date' => date('Y-m-d'), 'description' => $tag.' unbalanced',
        'lines' => [
            ['account_id' => $acc('1101'), 'debit' => 100, 'credit' => 0],
            ['account_id' => $acc('4101'), 'debit' => 0, 'credit' => 40],
        ],
    ], null, 'sptest-vch-bad-'.strtolower($tag)));
    $voucher = ShellFormDomain::save('draft', 'voucher', 1, $cid, 1, [
        'voucher_date' => date('Y-m-d'), 'description' => $tag.' balanced',
        'lines' => [
            ['account_id' => $acc('1101'), 'debit' => 100, 'credit' => 0],
            ['account_id' => $acc('4101'), 'debit' => 0, 'credit' => 100],
        ],
    ], null, 'sptest-vch-ok-'.strtolower($tag));
    if ($pdo->query("SELECT status FROM acc_vouchers WHERE id=$voucher")->fetchColumn() !== 'draft') {
        sp_fail('manual voucher was not stored as draft');
    }
    $vchProposal = ShellFormDomain::action('posting.propose', 'shell_post_voucher', 1, $cid, 1, $voucher, [])['id'];
    if ($pdo->query("SELECT status FROM acc_vouchers WHERE id=$voucher")->fetchColumn() !== 'draft') {
        sp_fail('voucher proposal posted the draft');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $vchProposal, 1, 'sptest-vch-appr');
    if ($pdo->query("SELECT status FROM acc_vouchers WHERE id=$voucher")->fetchColumn() !== 'draft') {
        sp_fail('approval alone posted the voucher');
    }
    sp_expect('permission_denied', static fn () => ShellProposalWorkflow::transition($pdo, $viewer, 'execute', $vchProposal, 2, 'sptest-vch-view'));
    sp_expect('proposal_not_scoped', static fn () => ShellProposalWorkflow::transition($pdo, $scope(1, $otherCompany), 'execute', $vchProposal, 2, 'sptest-vch-xco'));
    $vchExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $vchProposal, 2, 'sptest-vch-exec');
    $vchReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $vchProposal, 2, 'sptest-vch-exec');
    $vchRepeat = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $vchProposal, 3, 'sptest-vch-rep2');
    if (($vchExec['executed'] ?? false) !== true || ($vchReplay['replay'] ?? false) !== true || ($vchRepeat['replay'] ?? false) !== true
        || $pdo->query("SELECT status FROM acc_vouchers WHERE id=$voucher")->fetchColumn() !== 'final') {
        sp_fail('voucher post did not execute once');
    }

    $pdo->prepare("INSERT INTO acc_vouchers (workspace_id,company_id,voucher_no,voucher_date,voucher_type,status,description,total_debit,total_credit,created_by,created_at,updated_at) VALUES (1,?,?,?,'general','draft',?,100,40,1,NOW(),NOW())")
        ->execute([$cid, $tag.'-UNB', date('Y-m-d'), $tag.' raw unbalanced']);
    $unbalanced = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO acc_voucher_lines (workspace_id,voucher_id,line_no,account_id,description,debit,credit,created_at) VALUES (1,?,1,?, ?,100,0,NOW()),(1,?,2,?, ?,0,40,NOW())')
        ->execute([$unbalanced, $acc('1101'), $tag, $unbalanced, $acc('4101'), $tag]);
    InProcessKernel::useScope($maker);
    $badPost = ShellFormDomain::action('posting.propose', 'shell_post_voucher', 1, $cid, 1, $unbalanced, [])['id'];
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $badPost, 1, 'sptest-vch-bad-ap');
    sp_expect('سند حسابداری بالانس نیست', static fn () => ShellProposalWorkflow::transition($pdo, $checker, 'execute', $badPost, 2, 'sptest-vch-bad-ex'));
    if ($pdo->query("SELECT status FROM acc_vouchers WHERE id=$unbalanced")->fetchColumn() !== 'draft') {
        sp_fail('unbalanced voucher was posted');
    }
    VoucherDomain::deleteDraft(1, $cid, 1, $unbalanced);

    $fy = (int) $pdo->query("SELECT id FROM acc_fiscal_years WHERE company_id=$cid AND status='open' ORDER BY id LIMIT 1")->fetchColumn();
    InProcessKernel::useScope($maker);
    $hold = ShellFormDomain::save('draft', 'voucher', 1, $cid, 1, [
        'voucher_date' => date('Y-m-d'), 'description' => $tag.' hold-close',
        'lines' => [
            ['account_id' => $acc('1101'), 'debit' => 10, 'credit' => 0],
            ['account_id' => $acc('4101'), 'debit' => 0, 'credit' => 10],
        ],
    ], null, 'sptest-vch-hold-'.strtolower($tag));
    $closeProposal = ShellFormDomain::action('posting.propose', 'shell_close_fiscal_year', 1, $cid, 1, $fy, [])['id'];
    if ($pdo->query("SELECT status FROM acc_fiscal_years WHERE id=$fy")->fetchColumn() !== 'open') {
        sp_fail('fiscal close proposal closed the year');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $closeProposal, 1, 'sptest-fy-appr01');
    if ($pdo->query("SELECT status FROM acc_fiscal_years WHERE id=$fy")->fetchColumn() !== 'open') {
        sp_fail('approval alone closed the fiscal year');
    }
    sp_expect('اسناد موقت این دوره را تعیین تکلیف کنید', static fn () => ShellProposalWorkflow::transition($pdo, $checker, 'execute', $closeProposal, 2, 'sptest-fy-block1'));
    VoucherDomain::deleteDraft(1, $cid, 1, $hold);
    sp_expect('permission_denied', static fn () => ShellProposalWorkflow::transition($pdo, $viewer, 'execute', $closeProposal, 2, 'sptest-fy-view01'));
    sp_expect('proposal_not_scoped', static fn () => ShellProposalWorkflow::transition($pdo, $scope(1, $otherCompany), 'execute', $closeProposal, 2, 'sptest-fy-xco001'));
    $fyExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $closeProposal, 2, 'sptest-fy-exec01');
    $fyReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $closeProposal, 2, 'sptest-fy-exec01');
    if (($fyExec['executed'] ?? false) !== true || ($fyReplay['replay'] ?? false) !== true
        || $pdo->query("SELECT status FROM acc_fiscal_years WHERE id=$fy")->fetchColumn() !== 'closed') {
        sp_fail('fiscal year close did not execute once');
    }

    InProcessKernel::useScope($maker);
    $profileId = ShellFormDomain::save('profile', 'company_profile', 1, $cid, 1, [
        'trade_name' => $tag.' trade', 'activity_type' => 'بازرگانی', 'tax_office_name' => $tag,
    ], null, 'sptest-prof-'.strtolower($tag));
    $again = ShellFormDomain::save('profile', 'company_profile', 1, $cid, 1, [
        'trade_name' => $tag.' trade', 'activity_type' => 'بازرگانی', 'tax_office_name' => $tag,
    ], null, 'sptest-prof-'.strtolower($tag));
    if ($profileId !== $again || $pdo->query('SELECT trade_name FROM acc_company_profiles WHERE id='.$profileId)->fetchColumn() !== $tag.' trade') {
        sp_fail('company profile save was not idempotent');
    }
    InProcessKernel::useScope($viewer);
    sp_expect('permission_denied', static fn () => ShellFormDomain::save('profile', 'company_profile', 1, $cid, $ids['viewer'], [
        'trade_name' => 'nope',
    ], $profileId, ''));
    InProcessKernel::useScope($maker);
    InProcessKernel::useScope($scope(1, $otherCompany));
    sp_expect('record_not_in_scope', static fn () => ShellFormDomain::save('profile', 'company_profile', 1, $otherCompany, 1, [
        'trade_name' => 'hijack',
    ], $profileId, ''));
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
