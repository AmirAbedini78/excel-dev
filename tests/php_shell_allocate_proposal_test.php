<?php
/**
 * Shell AR/AP allocation through propose -> approve -> execute.
 * Runs only against the local exceldev_sor database and removes every row it creates.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root.'/app/Core/InProcessKernel.php';
InProcessKernel::boot($root);
$pdo = pdo();
if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    fwrite(STDERR, "FAIL: allocate test only runs on the local exceldev_sor database\n");
    exit(1);
}

function sa_fail(string $msg): void
{
    if (isset($GLOBALS['sa_cleanup']) && is_callable($GLOBALS['sa_cleanup'])) {
        ($GLOBALS['sa_cleanup'])();
        InProcessKernel::clearScope();
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function sa_expect(string $needle, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (!str_contains($e->getMessage(), $needle)) {
            sa_fail("expected '$needle' got ".$e->getMessage());
        }

        return;
    }
    sa_fail("expected failure containing '$needle'");
}

$tag = 'SATEST'.strtoupper(bin2hex(random_bytes(3)));
$ids = ['company' => 0, 'checker' => 0, 'approver' => 0, 'viewer' => 0, 'role' => 0];
$seed = [
    'inv' => (int) $pdo->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn(),
    'c100' => (int) $pdo->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn(),
    's200' => (int) $pdo->query("SELECT COUNT(*) FROM acc_parties WHERE code='S-200'")->fetchColumn(),
];

$cleanup = static function () use ($pdo, &$ids): void {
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
};
$GLOBALS['sa_cleanup'] = $cleanup;

try {
    $pdo->prepare("INSERT INTO companies (name, workspace_id, active, company_type, created_at, updated_at) VALUES (?,1,1,'بازرگانی',NOW(),NOW())")->execute([$tag]);
    $cid = $ids['company'] = (int) $pdo->lastInsertId();
    AccountingSchema::seedCompany(1, $cid);
    $pdo->prepare("INSERT INTO acc_parties (workspace_id,company_id,code,name,party_type,active,credit_limit,created_at,updated_at) VALUES (1,?,'C-A',?,'customer',1,0,NOW(),NOW())")->execute([$cid, $tag.' مشتری']);
    $customer = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_parties (workspace_id,company_id,code,name,party_type,active,credit_limit,created_at,updated_at) VALUES (1,?,'S-A',?,'supplier',1,0,NOW(),NOW())")->execute([$cid, $tag.' تأمین']);
    $supplier = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_items (workspace_id,company_id,code,name,item_type,purchase_price_1,active,created_at,updated_at) VALUES (1,?,'SKU-A',?,'goods',0,1,NOW(),NOW())")->execute([$cid, $tag.' کالا']);
    $item = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_warehouses (workspace_id,company_id,code,name,warehouse_type,active,created_at,updated_at) VALUES (1,?,'WH-A',?,'general',1,NOW(),NOW())")->execute([$cid, $tag.' انبار']);
    $warehouse = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_cash_accounts (workspace_id,company_id,account_kind,code,name,opening_balance,active,created_at,updated_at) VALUES (1,?,'cash','CASH-A',?,0,1,NOW(),NOW())")->execute([$cid, $tag.' صندوق']);
    $cash = (int) $pdo->lastInsertId();

    $adminRole = (int) $pdo->query('SELECT role_id FROM workspace_members WHERE workspace_id=1 AND user_id=1')->fetchColumn();
    $pdo->prepare('INSERT INTO workspace_roles (workspace_id,name,role_key) VALUES (1,?,?)')->execute([$tag, strtolower($tag)]);
    $ids['role'] = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO workspace_role_permissions (role_id, permission_id) SELECT ?, id FROM workspace_permissions WHERE permission_key IN (\'ai.use\',\'ai.actions.approve\',\'sales.view\')')->execute([$ids['role']]);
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
    $run = static function (string $tool, int $record, array $input, string $approveKey, string $executeKey) use ($pdo, $maker, $checker, $cid): array {
        InProcessKernel::useScope($maker);
        $proposal = ShellFormDomain::action('posting.propose', $tool, 1, $cid, 1, $record, $input)['id'];
        ShellProposalWorkflow::transition($pdo, $checker, 'approve', $proposal, 1, $approveKey);

        return ShellProposalWorkflow::transition($pdo, $checker, 'execute', $proposal, 2, $executeKey) + ['proposal_id' => $proposal];
    };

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
    $buy = ShellFormDomain::save('draft', 'purchase', 1, $cid, 1, [
        'party_id' => $supplier, 'document_date' => date('Y-m-d'), 'doc_type' => 'purchase_invoice_goods',
        'lines' => [['item_id' => $item, 'quantity' => 2, 'unit_price' => 1000, 'discount_amount' => 0]],
    ], null, 'satest-buy-'.strtolower($tag));
    $run('shell_inventory_receipt', $buy, ['warehouse_id' => $warehouse], 'satest-buy-rcpt-ap', 'satest-buy-rcpt-ex');

    InProcessKernel::useScope($maker);
    $sale = ShellFormDomain::save('draft', 'sales', 1, $cid, 1, [
        'party_id' => $customer, 'document_date' => date('Y-m-d'),
        'lines' => [['item_id' => $item, 'quantity' => 1, 'unit_price' => 2000, 'discount_amount' => 0, 'tax_percent' => 0]],
    ], null, 'satest-sale-'.strtolower($tag));
    $run('shell_confirm_sales_order', $sale, [], 'satest-sale-cfm-ap', 'satest-sale-cfm-ex');
    $run('shell_reserve_sales_stock', $sale, ['warehouse_id' => $warehouse], 'satest-sale-rsv-ap', 'satest-sale-rsv-ex');
    $deliver = $run('shell_deliver_sales_stock', $sale, ['warehouse_id' => $warehouse, 'delivery_date' => date('Y-m-d')], 'satest-sale-dlv-ap', 'satest-sale-dlv-ex');
    $deliveryId = (int) ($deliver['domain_result']['id'] ?? $deliver['record_id'] ?? 0);
    if ($deliveryId < 1) {
        $deliveryId = (int) $pdo->query("SELECT id FROM acc_sales_deliveries WHERE company_id=$cid ORDER BY id DESC LIMIT 1")->fetchColumn();
    }
    InProcessKernel::useScope($maker);
    $invoice = (int) ShellFormDomain::action('sales.invoice_draft', 'acc_sales_deliveries', 1, $cid, 1, $deliveryId, [])['id'];
    $run('shell_post_sales_invoice', $invoice, [], 'satest-sale-pst-ap', 'satest-sale-pst-ex');
    if ($count("SELECT COUNT(*) FROM erp_ar_postings WHERE company_id=$cid AND invoice_doc_id=$invoice") !== 1) {
        sa_fail('sales invoice was not posted');
    }
    $invoiceNet = (string) $pdo->query("SELECT net_total FROM acc_sales_docs WHERE id=$invoice")->fetchColumn();

    InProcessKernel::useScope($maker);
    $receipt = ShellFormDomain::save('draft', 'ar_receipt', 1, $cid, 1, [
        'party_id' => $customer, 'cash_account_id' => $cash, 'payment_method' => 'bank_transfer',
        'receipt_date' => date('Y-m-d'), 'amount' => 2500, 'description' => $tag,
    ], null, 'satest-ar-'.strtolower($tag));
    InProcessKernel::useScope($checker);
    ShellFormDomain::action('treasury.ar_receipt_confirm', 'erp_ar_receipts', 1, $cid, $ids['checker'], $receipt, []);
    $run('shell_post_ar_receipt', $receipt, [], 'satest-ar-pst-ap', 'satest-ar-pst-ex');
    if ($pdo->query("SELECT status FROM erp_ar_receipts WHERE id=$receipt")->fetchColumn() !== 'posted') {
        sa_fail('AR receipt was not posted');
    }
    $view = ShellPostingDomain::cashSettlementView('ar', 1, $cid, $receipt, 'posted', '2500.00');
    if (($view['settlement_label'] ?? '') !== 'ثبت‌شده — تخصیص‌نیافته' || str_contains((string) ($view['settlement_label'] ?? ''), 'PAID') || str_contains((string) ($view['settlement_label'] ?? ''), 'پرداخت‌شده')) {
        sa_fail('unallocated posted receipt was labeled as paid');
    }
    if (($view['unallocated'] ?? '') !== '2500.00') {
        sa_fail('posted receipt remaining was not 2500.00');
    }

    $vouchers = static fn (): int => $count("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid");
    $postedVouchers = $vouchers();
    $arAlloc = static fn (): int => $count("SELECT COUNT(*) FROM erp_ar_allocations WHERE company_id=$cid AND status='active'");

    InProcessKernel::useScope($viewer);
    sa_expect('permission_denied', static fn () => ShellFormDomain::action('posting.propose', 'shell_allocate_ar_receipt', 1, $cid, $ids['viewer'], $receipt, [
        'invoice_doc_id' => $invoice, 'amount' => 500,
    ]));
    InProcessKernel::clearScope();
    sa_expect('scope_required', static fn () => ShellPostingDomain::propose('shell_allocate_ar_receipt', 1, $cid, 1, $receipt, [
        'invoice_doc_id' => $invoice, 'amount' => 500,
    ]));
    InProcessKernel::useScope($maker);
    sa_expect('مبلغ تخصیص از مانده فاکتور بیشتر است', static fn () => ShellFormDomain::action('posting.propose', 'shell_allocate_ar_receipt', 1, $cid, 1, $receipt, [
        'invoice_doc_id' => $invoice, 'amount' => ((float) $invoiceNet) + 1,
    ]));
    if ($arAlloc() !== 0) {
        sa_fail('rejected over-open proposal wrote an allocation');
    }

    $allocProposal = ShellFormDomain::action('posting.propose', 'shell_allocate_ar_receipt', 1, $cid, 1, $receipt, [
        'invoice_doc_id' => $invoice, 'amount' => 800,
    ])['id'];
    $again = ShellFormDomain::action('posting.propose', 'shell_allocate_ar_receipt', 1, $cid, 1, $receipt, [
        'invoice_doc_id' => $invoice, 'amount' => 800,
    ])['id'];
    if ($allocProposal !== $again) {
        sa_fail('identical AR allocate proposal was duplicated');
    }
    $stored = json_decode((string) $pdo->query("SELECT arguments_json FROM ai_action_proposals WHERE id=$allocProposal")->fetchColumn(), true) ?: [];
    if (($stored['data']['amount'] ?? '') !== '800.00' || (int) ($stored['data']['invoice_doc_id'] ?? 0) !== $invoice) {
        sa_fail('AR allocate proposal did not store invoice and amount');
    }
    if ($arAlloc() !== 0 || $vouchers() !== $postedVouchers) {
        sa_fail('AR allocate proposal wrote an allocation or voucher');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $allocProposal, 1, 'satest-ar-alc-ap');
    if ($arAlloc() !== 0 || $pdo->query("SELECT status FROM ai_action_proposals WHERE id=$allocProposal")->fetchColumn() !== 'approved' || $vouchers() !== $postedVouchers) {
        sa_fail('approval alone allocated the AR receipt');
    }
    sa_expect('permission_denied', static fn () => ShellProposalWorkflow::transition($pdo, $viewer, 'execute', $allocProposal, 2, 'satest-ar-alc-vw'));
    $otherCompany = (int) $pdo->query("SELECT id FROM companies WHERE workspace_id=1 AND active=1 AND id<>$cid ORDER BY id LIMIT 1")->fetchColumn();
    sa_expect('proposal_not_scoped', static fn () => ShellProposalWorkflow::transition($pdo, $scope(1, $otherCompany), 'execute', $allocProposal, 2, 'satest-ar-alc-xo'));
    $exec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $allocProposal, 2, 'satest-ar-alc-ex');
    $replay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $allocProposal, 2, 'satest-ar-alc-ex');
    $repeat = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $allocProposal, 3, 'satest-ar-alc-rp');
    if (($exec['executed'] ?? false) !== true || ($exec['posting'] ?? '') !== 'settlement' || ($replay['replay'] ?? false) !== true || ($repeat['replay'] ?? false) !== true) {
        sa_fail('AR allocate did not execute once as settlement');
    }
    if ($arAlloc() !== 1 || $vouchers() !== $postedVouchers) {
        sa_fail('AR allocate wrote a voucher or a second allocation');
    }
    $key = ShellPostingDomain::effectKey(1, $cid, $allocProposal, 'shell_allocate_ar_receipt', $receipt);
    if ($pdo->query("SELECT idempotency_key FROM erp_ar_allocations WHERE company_id=$cid AND receipt_id=$receipt")->fetchColumn() !== $key) {
        sa_fail('AR allocate did not reuse the stored proposal effect key');
    }
    if (PurchaseMatchingDomain::fixed(ArSettlementDomain::unallocatedReceiptAmount(1, $cid, $receipt), 2) !== '1700.00') {
        sa_fail('AR receipt remaining after allocate was not 1700.00');
    }
    if (PurchaseMatchingDomain::fixed(ArSettlementDomain::invoiceOpenAmount(1, $cid, $invoice), 2) !== PurchaseMatchingDomain::fixed(PurchaseMatchingDomain::scaled($invoiceNet, 2, 10000000000) - 80000, 2)) {
        sa_fail('AR invoice open amount did not drop by the allocated amount');
    }
    $partial = ShellPostingDomain::cashSettlementView('ar', 1, $cid, $receipt, 'posted', '2500.00');
    if (($partial['settlement_label'] ?? '') !== 'ثبت‌شده — تخصیص جزئی') {
        sa_fail('partially allocated receipt label was wrong');
    }

    InProcessKernel::useScope($maker);
    $svc = ShellFormDomain::save('draft', 'purchase', 1, $cid, 1, [
        'party_id' => $supplier, 'document_date' => date('Y-m-d'), 'doc_type' => 'purchase_invoice_service',
        'lines' => [['item_id' => $item, 'quantity' => 1, 'unit_price' => 1500, 'discount_amount' => 0]],
    ], null, 'satest-svc-'.strtolower($tag));
    $run('shell_validate_purchase_invoice', $svc, [], 'satest-ap-val-ap', 'satest-ap-val-ex');
    InProcessKernel::useScope($maker);
    $apprProposal = ShellFormDomain::action('posting.propose', 'shell_approve_purchase_invoice', 1, $cid, 1, $svc, [])['id'];
    ShellProposalWorkflow::transition($pdo, $approver, 'approve', $apprProposal, 1, 'satest-ap-apr-ap');
    ShellProposalWorkflow::transition($pdo, $approver, 'execute', $apprProposal, 2, 'satest-ap-apr-ex');
    $run('shell_post_purchase_invoice', $svc, [], 'satest-ap-pst-ap', 'satest-ap-pst-ex');
    if (ApPostingDomain::workflowStatus(1, $cid, $svc)['status'] !== 'posted') {
        sa_fail('service purchase invoice was not posted');
    }
    $svcNet = (string) $pdo->query("SELECT net_total FROM acc_purchase_docs WHERE id=$svc")->fetchColumn();

    InProcessKernel::useScope($maker);
    $payment = ShellFormDomain::save('draft', 'ap_payment', 1, $cid, 1, [
        'party_id' => $supplier, 'cash_account_id' => $cash, 'payment_method' => 'bank_transfer',
        'payment_date' => date('Y-m-d'), 'amount' => 2000, 'description' => $tag,
    ], null, 'satest-ap-pay-'.strtolower($tag));
    InProcessKernel::useScope($checker);
    ShellFormDomain::action('treasury.ap_payment_confirm', 'erp_ap_payments', 1, $cid, $ids['checker'], $payment, []);
    $run('shell_post_ap_payment', $payment, [], 'satest-ap-pay-ap', 'satest-ap-pay-ex');
    if ($pdo->query("SELECT status FROM erp_ap_payments WHERE id=$payment")->fetchColumn() !== 'posted') {
        sa_fail('AP payment was not posted');
    }
    $payView = ShellPostingDomain::cashSettlementView('ap', 1, $cid, $payment, 'posted', '2000.00');
    if (($payView['settlement_label'] ?? '') !== 'ثبت‌شده — تخصیص‌نیافته' || str_contains((string) ($payView['settlement_label'] ?? ''), 'PAID') || ($payView['unallocated'] ?? '') !== '2000.00') {
        sa_fail('unallocated posted payment was labeled as paid');
    }

    $postedVouchers = $vouchers();
    $apAlloc = static fn (): int => $count("SELECT COUNT(*) FROM erp_ap_allocations WHERE company_id=$cid AND status='active'");
    InProcessKernel::useScope($viewer);
    sa_expect('permission_denied', static fn () => ShellFormDomain::action('posting.propose', 'shell_allocate_ap_payment', 1, $cid, $ids['viewer'], $payment, [
        'invoice_doc_id' => $svc, 'amount' => 400,
    ]));
    InProcessKernel::useScope($maker);
    sa_expect('مبلغ تخصیص از مانده فاکتور بیشتر است', static fn () => ShellFormDomain::action('posting.propose', 'shell_allocate_ap_payment', 1, $cid, 1, $payment, [
        'invoice_doc_id' => $svc, 'amount' => ((float) $svcNet) + 1,
    ]));
    $payProposal = ShellFormDomain::action('posting.propose', 'shell_allocate_ap_payment', 1, $cid, 1, $payment, [
        'invoice_doc_id' => $svc, 'amount' => 400,
    ])['id'];
    if ($apAlloc() !== 0) {
        sa_fail('AP allocate proposal wrote an allocation');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $payProposal, 1, 'satest-ap-alc-ap');
    if ($apAlloc() !== 0 || $vouchers() !== $postedVouchers) {
        sa_fail('approval alone allocated the AP payment');
    }
    sa_expect('permission_denied', static fn () => ShellProposalWorkflow::transition($pdo, $viewer, 'execute', $payProposal, 2, 'satest-ap-alc-vw'));
    $payExec = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $payProposal, 2, 'satest-ap-alc-ex');
    $payReplay = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $payProposal, 2, 'satest-ap-alc-ex');
    if (($payExec['executed'] ?? false) !== true || ($payExec['posting'] ?? '') !== 'settlement' || ($payReplay['replay'] ?? false) !== true || $apAlloc() !== 1 || $vouchers() !== $postedVouchers) {
        sa_fail('AP allocate did not execute once as settlement');
    }
    $payKey = ShellPostingDomain::effectKey(1, $cid, $payProposal, 'shell_allocate_ap_payment', $payment);
    if ($pdo->query("SELECT idempotency_key FROM erp_ap_allocations WHERE company_id=$cid AND payment_id=$payment")->fetchColumn() !== $payKey) {
        sa_fail('AP allocate did not reuse the stored proposal effect key');
    }
    if (PurchaseMatchingDomain::fixed(ApSettlementDomain::unallocatedPaymentAmount(1, $cid, $payment), 2) !== '1600.00') {
        sa_fail('AP payment remaining after allocate was not 1600.00');
    }
    $openPay = ApPostingDomain::invoiceOutstanding(1, $cid, $svc);
    if ((string) ($openPay['outstanding'] ?? '') !== PurchaseMatchingDomain::fixed(PurchaseMatchingDomain::scaled($svcNet, 2, 10000000000) - 40000, 2)) {
        sa_fail('AP invoice outstanding did not drop by the allocated amount');
    }

    foreach (['shell_allocate_ar_receipt', 'shell_allocate_ap_payment'] as $tool) {
        if (!ShellPostingDomain::has($tool) || !in_array($tool, ShellProposalWorkflow::SHELL_EXECUTE_TOOLS, true)) {
            sa_fail("allocate tool $tool is not executable");
        }
        if (ShellPostingDomain::permissions($tool) !== ['accounting.treasury.manage']) {
            sa_fail("allocate tool $tool does not require treasury.manage");
        }
        if (ShellPostingDomain::OPERATIONS[$tool][4] !== 'settlement') {
            sa_fail("allocate tool $tool claimed a non-settlement effect");
        }
    }
} catch (Throwable $e) {
    $cleanup();
    InProcessKernel::clearScope();
    sa_fail($e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
}
$cleanup();
InProcessKernel::clearScope();
if ((int) $pdo->query("SELECT COUNT(*) FROM companies WHERE name LIKE 'SATEST%'")->fetchColumn() !== 0) {
    sa_fail('fixture company was not removed');
}
if ((int) $pdo->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn() !== $seed['inv']
    || (int) $pdo->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn() !== $seed['c100']
    || (int) $pdo->query("SELECT COUNT(*) FROM acc_parties WHERE code='S-200'")->fetchColumn() !== $seed['s200']) {
    sa_fail('seed fixtures INV-1/C-100/S-200 changed');
}
echo "SHELL ALLOCATE PROPOSAL TEST: PASS\n";
