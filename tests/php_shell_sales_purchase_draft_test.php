<?php
/**
 * P05 — sales/purchase document types, warehouse persistence, draft delete, O2C shell contract.
 * Runs only against the local exceldev_sor database and removes every row it creates.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_sales_purchase_draft_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root.'/app/Core/InProcessKernel.php';
InProcessKernel::boot($root);
$pdo = pdo();
if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    fwrite(STDERR, "FAIL: sales/purchase draft test only runs on the local exceldev_sor database\n");
    exit(1);
}

function sd_fail(string $msg): void
{
    throw new RuntimeException($msg);
}

function sd_expect(string $needle, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (! str_contains($e->getMessage(), $needle)) {
            sd_fail("expected '$needle' got ".$e->getMessage());
        }

        return;
    }
    sd_fail("expected failure containing '$needle'");
}

function sd_flush_modules(): void
{
    $ref = new ReflectionProperty(ModuleRegistry::class, 'cache');
    $ref->setAccessible(true);
    $ref->setValue(null, []);
}

$tag = 'P05T'.strtoupper(bin2hex(random_bytes(3)));
$ids = ['company' => 0, 'checker' => 0, 'viewer' => 0, 'role' => 0, 'p2p' => null];
$seedInv = (int) $pdo->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn();
$seedInvStatus = (string) $pdo->query("SELECT workflow_status FROM acc_sales_docs WHERE document_no='INV-1' LIMIT 1")->fetchColumn();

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
        foreach (['acc_sales_lines' => 'acc_sales_docs', 'acc_purchase_lines' => 'acc_purchase_docs', 'acc_voucher_lines' => 'acc_vouchers'] as $child => $parent) {
            $fk = ['acc_sales_lines' => 'sales_doc_id', 'acc_purchase_lines' => 'purchase_doc_id', 'acc_voucher_lines' => 'voucher_id'][$child];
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
    if ($ids['p2p'] !== null) {
        $pdo->exec('UPDATE workspace_modules SET enabled='.(int) $ids['p2p'].' WHERE workspace_id=1 AND module_key=\'p2p\'');
        sd_flush_modules();
    }
};

try {
    $pdo->prepare("INSERT INTO companies (name, workspace_id, active, company_type, created_at, updated_at) VALUES (?,1,1,'بازرگانی',NOW(),NOW())")->execute([$tag]);
    $cid = $ids['company'] = (int) $pdo->lastInsertId();
    AccountingSchema::seedCompany(1, $cid);
    $pdo->prepare("INSERT INTO acc_parties (workspace_id,company_id,code,name,party_type,active,credit_limit,created_at,updated_at) VALUES (1,?,'C-T',?,'customer',1,0,NOW(),NOW())")->execute([$cid, $tag.' مشتری']);
    $customer = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_parties (workspace_id,company_id,code,name,party_type,active,credit_limit,created_at,updated_at) VALUES (1,?,'S-T',?,'supplier',1,0,NOW(),NOW())")->execute([$cid, $tag.' تأمین']);
    $supplier = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_items (workspace_id,company_id,code,name,item_type,purchase_price_1,active,created_at,updated_at) VALUES (1,?,'SKU-T',?,'goods',0,1,NOW(),NOW())")->execute([$cid, $tag.' کالا']);
    $item = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_warehouses (workspace_id,company_id,code,name,warehouse_type,active,created_at,updated_at) VALUES (1,?,'WH-T',?,'general',1,NOW(),NOW())")->execute([$cid, $tag.' انبار']);
    $warehouse = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_cost_centers (workspace_id,company_id,code,name,active,created_at,updated_at) VALUES (1,?,'CC-T',?,1,NOW(),NOW())")->execute([$cid, $tag.' مرکز']);
    $costCenter = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO acc_projects (workspace_id,company_id,code,name,active,created_at,updated_at) VALUES (1,?,'PR-T',?,1,NOW(),NOW())")->execute([$cid, $tag.' پروژه']);
    $project = (int) $pdo->lastInsertId();

    $adminRole = (int) $pdo->query('SELECT role_id FROM workspace_members WHERE workspace_id=1 AND user_id=1')->fetchColumn();
    $pdo->prepare('INSERT INTO workspace_roles (workspace_id,name,role_key) VALUES (1,?,?)')->execute([$tag, strtolower($tag)]);
    $ids['role'] = (int) $pdo->lastInsertId();
    $pdo->prepare("INSERT INTO workspace_role_permissions (role_id, permission_id) SELECT ?, id FROM workspace_permissions WHERE permission_key IN ('accounting.sales.view','accounting.purchase.view')")->execute([$ids['role']]);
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
    $line = [['item_id' => $item, 'quantity' => 2, 'unit_price' => 1500, 'discount_amount' => 0, 'tax_percent' => 0]];
    $vouchers = static fn (): int => (int) $pdo->query("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid")->fetchColumn();
    $stock = static fn (): int => (int) $pdo->query("SELECT COUNT(*) FROM acc_stock_movements WHERE company_id=$cid")->fetchColumn();

    if (ShellFormDomain::permission('draft', 'sales', 'delete') !== 'accounting.sales.manage') {
        sd_fail('sales draft delete permission is closed');
    }
    if (ShellFormDomain::permission('draft', 'purchase', 'delete') !== 'accounting.purchase.manage') {
        sd_fail('purchase draft delete permission is closed');
    }
    if (ShellFormDomain::permission('draft', 'voucher', 'delete') !== 'accounting.vouchers.manage') {
        sd_fail('voucher draft delete permission is closed');
    }
    if (ShellFormDomain::permission('draft', 'sales', 'update') !== null) {
        sd_fail('sales draft update should stay closed');
    }

    InProcessKernel::useScope($maker);
    $preinvoice = ShellFormDomain::save('draft', 'sales', 1, $cid, 1, [
        'party_id' => $customer, 'document_date' => date('Y-m-d'), 'doc_type' => 'preinvoice',
        'warehouse_id' => $warehouse, 'cost_center_id' => $costCenter, 'project_id' => $project,
        'taxpayer_status' => 'waiting', 'notes' => $tag.' preinvoice', 'lines' => $line,
    ], null, 'p05-pre-'.strtolower($tag));
    $invoice = ShellFormDomain::save('draft', 'sales', 1, $cid, 1, [
        'party_id' => $customer, 'document_date' => date('Y-m-d'), 'doc_type' => 'invoice',
        'warehouse_id' => $warehouse, 'notes' => $tag.' invoice', 'lines' => $line,
    ], null, 'p05-inv-'.strtolower($tag));
    $return = ShellFormDomain::save('draft', 'sales', 1, $cid, 1, [
        'party_id' => $customer, 'document_date' => date('Y-m-d'), 'doc_type' => 'return',
        'warehouse_id' => $warehouse, 'taxpayer_status' => 'not_sent', 'notes' => $tag.' return', 'lines' => $line,
    ], null, 'p05-ret-'.strtolower($tag));

    $row = static function (int $id) use ($pdo): array {
        $st = $pdo->prepare('SELECT doc_type,workflow_status,warehouse_id,cost_center_id,project_id,taxpayer_status FROM acc_sales_docs WHERE id=?');
        $st->execute([$id]);

        return $st->fetch(PDO::FETCH_ASSOC) ?: [];
    };
    $pre = $row($preinvoice);
    if (($pre['doc_type'] ?? '') !== 'preinvoice' || ($pre['workflow_status'] ?? '') !== 'draft' || (int) ($pre['warehouse_id'] ?? 0) !== $warehouse
        || (int) ($pre['cost_center_id'] ?? 0) !== $costCenter || (int) ($pre['project_id'] ?? 0) !== $project || ($pre['taxpayer_status'] ?? '') !== 'waiting') {
        sd_fail('preinvoice was not stored with type, warehouse, cost center, project and taxpayer');
    }
    if (($row($invoice)['doc_type'] ?? '') !== 'invoice' || ($row($invoice)['workflow_status'] ?? '') !== 'draft' || (int) $row($invoice)['warehouse_id'] !== $warehouse) {
        sd_fail('invoice draft type or warehouse missing');
    }
    if (($row($return)['doc_type'] ?? '') !== 'return' || (int) $row($return)['warehouse_id'] !== $warehouse) {
        sd_fail('sales return type or warehouse missing');
    }
    $lineWh = (int) $pdo->query("SELECT warehouse_id FROM acc_sales_lines WHERE sales_doc_id=$preinvoice LIMIT 1")->fetchColumn();
    if ($lineWh !== $warehouse) {
        sd_fail('sales line warehouse was not copied from the document');
    }
    if ($vouchers() !== 0 || $stock() !== 0) {
        sd_fail('sales draft create posted GL or stock');
    }

    sd_expect('نوع سند معتبر نیست', static fn () => ShellFormDomain::save('draft', 'sales', 1, $cid, 1, [
        'party_id' => $customer, 'document_date' => date('Y-m-d'), 'doc_type' => 'quote', 'lines' => $line,
    ], null, 'p05-bad-'.strtolower($tag)));

    $confirm = ShellFormDomain::action('posting.propose', 'shell_confirm_sales_order', 1, $cid, 1, $preinvoice, [])['id'];
    if ($row($preinvoice)['workflow_status'] !== 'draft') {
        sd_fail('O2C confirm proposal changed the preinvoice');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $confirm, 1, 'p05-pre-approve');
    if ($row($preinvoice)['workflow_status'] !== 'draft') {
        sd_fail('O2C approval alone confirmed the preinvoice');
    }
    $confirmed = ShellProposalWorkflow::transition($pdo, $checker, 'execute', $confirm, 2, 'p05-pre-exec01');
    if (($confirmed['executed'] ?? false) !== true || $row($preinvoice)['workflow_status'] !== 'approved') {
        sd_fail('O2C confirm did not execute on the shell path');
    }
    InProcessKernel::useScope($maker);
    sd_expect('فقط پیش‌نویس فروش قابل حذف/ابطال است', static fn () => ShellFormDomain::delete('draft', 'sales', 1, $cid, 1, $preinvoice));

    InProcessKernel::useScope($maker);
    $billing = ShellFormDomain::save('draft', 'sales', 1, $cid, 1, [
        'party_id' => $customer, 'document_date' => date('Y-m-d'), 'doc_type' => 'invoice',
        'warehouse_id' => $warehouse, 'notes' => OrderToCashDomain::BILLING_NOTE_MARKER.' '.$tag, 'lines' => $line,
    ], null, 'p05-bill-'.strtolower($tag));
    $preBill = ShellFormDomain::save('draft', 'sales', 1, $cid, 1, [
        'party_id' => $customer, 'document_date' => date('Y-m-d'), 'doc_type' => 'preinvoice',
        'notes' => OrderToCashDomain::BILLING_NOTE_MARKER.' '.$tag.' pre', 'lines' => $line,
    ], null, 'p05-prebill-'.strtolower($tag));
    $retBill = ShellFormDomain::save('draft', 'sales', 1, $cid, 1, [
        'party_id' => $customer, 'document_date' => date('Y-m-d'), 'doc_type' => 'return',
        'notes' => OrderToCashDomain::BILLING_NOTE_MARKER.' '.$tag.' ret', 'lines' => $line,
    ], null, 'p05-retbill-'.strtolower($tag));
    $billRow = ['id' => $billing, 'doc_type' => 'invoice', 'workflow_status' => 'draft'];
    if (! ShellPostingDomain::eligible('shell_post_sales_invoice', 1, $cid, $billRow)) {
        sd_fail('invoice is no longer AR-postable on the proposal path');
    }
    if (ShellPostingDomain::eligible('shell_post_sales_invoice', 1, $cid, ['id' => $preBill, 'doc_type' => 'preinvoice', 'workflow_status' => 'draft'])) {
        sd_fail('preinvoice became AR-postable');
    }
    if (ShellPostingDomain::eligible('shell_post_sales_invoice', 1, $cid, ['id' => $retBill, 'doc_type' => 'return', 'workflow_status' => 'draft'])) {
        sd_fail('sales return became AR-postable');
    }
    $postProposal = ShellFormDomain::action('posting.propose', 'shell_post_sales_invoice', 1, $cid, 1, $billing, [])['id'];
    if ($vouchers() !== 0 || (int) $pdo->query("SELECT COUNT(*) FROM erp_ar_postings WHERE invoice_doc_id=$billing")->fetchColumn() !== 0) {
        sd_fail('invoice posting proposal posted AR');
    }
    ShellProposalWorkflow::transition($pdo, $checker, 'approve', $postProposal, 1, 'p05-ar-approve');
    InProcessKernel::useScope($maker);
    if ($vouchers() !== 0 || (string) $pdo->query("SELECT workflow_status FROM acc_sales_docs WHERE id=$billing")->fetchColumn() !== 'draft') {
        sd_fail('invoice approval silently posted AR');
    }
    $linked = ShellFormDomain::save('draft', 'sales', 1, $cid, 1, [
        'party_id' => $customer, 'document_date' => date('Y-m-d'), 'doc_type' => 'invoice',
        'notes' => $tag.' linked', 'lines' => $line,
    ], null, 'p05-link-'.strtolower($tag));
    $pdo->prepare('INSERT INTO erp_o2c_invoice_links (workspace_id,company_id,source_sales_doc_id,invoice_doc_id,delivery_id,sales_line_id,item_id,quantity,line_total,status,created_by,created_at) VALUES (1,?,?,?,?,?,?,?,?,\'active\',1,NOW())')
        ->execute([$cid, $linked, $billing, 1, 1, $item, 1, 1500]);
    sd_expect('پیوند O2C', static fn () => ShellFormDomain::delete('draft', 'sales', 1, $cid, 1, $linked));
    if ((int) $pdo->query("SELECT COUNT(*) FROM acc_sales_docs WHERE id=$linked")->fetchColumn() !== 1) {
        sd_fail('linked sales draft was physically deleted');
    }

    ShellFormDomain::delete('draft', 'sales', 1, $cid, 1, $billing);
    if ((string) $pdo->query("SELECT workflow_status FROM acc_sales_docs WHERE id=$billing")->fetchColumn() !== 'void') {
        sd_fail('O2C billing draft was not cancelled');
    }

    $plain = ShellFormDomain::save('draft', 'sales', 1, $cid, 1, [
        'party_id' => $customer, 'document_date' => date('Y-m-d'), 'doc_type' => 'return',
        'notes' => $tag.' delete-me', 'lines' => $line,
    ], null, 'p05-del-'.strtolower($tag));
    ShellFormDomain::delete('draft', 'sales', 1, $cid, 1, $plain);
    if ((int) $pdo->query("SELECT COUNT(*) FROM acc_sales_docs WHERE id=$plain")->fetchColumn() !== 0) {
        sd_fail('plain sales draft was not deleted');
    }

    InProcessKernel::useScope($viewer);
    sd_expect('permission_denied', static fn () => ShellFormDomain::delete('draft', 'sales', 1, $cid, $ids['viewer'], $invoice));
    InProcessKernel::useScope($maker);

    $purchaseTypes = [
        'purchase_preinvoice_goods', 'purchase_contract_goods', 'purchase_return_goods', 'purchase_order_service',
        'purchase_preinvoice_service', 'purchase_contract_service', 'purchase_invoice_service', 'purchase_return_service',
        'purchase_order_goods', 'purchase_invoice_goods',
    ];
    $createdPurchases = [];
    foreach ($purchaseTypes as $i => $type) {
        $payload = [
            'party_id' => $supplier, 'document_date' => date('Y-m-d'), 'doc_type' => $type,
            'cost_center_id' => $costCenter, 'project_id' => $project, 'taxpayer_status' => 'waiting',
            'notes' => $tag.' '.$type, 'lines' => [['item_id' => $item, 'quantity' => 1, 'unit_price' => 800, 'discount_amount' => 0]],
        ];
        if (! str_contains($type, 'service')) {
            $payload['warehouse_id'] = $warehouse;
        }
        $id = ShellFormDomain::save('draft', 'purchase', 1, $cid, 1, $payload, null, 'p05-pur-'.$i.'-'.strtolower($tag));
        $st = $pdo->prepare('SELECT doc_type,workflow_status,warehouse_id,taxpayer_status FROM acc_purchase_docs WHERE id=?');
        $st->execute([$id]);
        $doc = $st->fetch(PDO::FETCH_ASSOC);
        if (($doc['doc_type'] ?? '') !== $type || ($doc['workflow_status'] ?? '') !== 'draft' || ($doc['taxpayer_status'] ?? '') !== 'waiting') {
            sd_fail("purchase type $type was not stored as draft");
        }
        if (str_contains($type, 'service')) {
            if ($doc['warehouse_id'] !== null) {
                sd_fail("service purchase $type stored a warehouse");
            }
        } elseif ((int) $doc['warehouse_id'] !== $warehouse) {
            sd_fail("goods purchase $type did not store warehouse");
        }
        $createdPurchases[$type] = $id;
    }
    if ($vouchers() !== 0 || $stock() !== 0) {
        sd_fail('purchase draft create posted GL or stock');
    }

    $ids['p2p'] = (int) $pdo->query("SELECT enabled FROM workspace_modules WHERE workspace_id=1 AND module_key='p2p'")->fetchColumn();
    $pdo->exec("UPDATE workspace_modules SET enabled=1 WHERE workspace_id=1 AND module_key='p2p'");
    sd_flush_modules();
    PurchaseMatchingDomain::ensurePolicyRow(1, $cid);
    $pdo->prepare('UPDATE erp_p2p_company_policy SET enforce_goods_match=1 WHERE workspace_id=1 AND company_id=?')->execute([$cid]);
    sd_expect('Fail-Closed', static fn () => ShellFormDomain::save('draft', 'purchase', 1, $cid, 1, [
        'party_id' => $supplier, 'document_date' => date('Y-m-d'), 'doc_type' => 'purchase_invoice_goods',
        'warehouse_id' => $warehouse, 'notes' => $tag.' p2p', 'lines' => [['item_id' => $item, 'quantity' => 1, 'unit_price' => 800]],
    ], null, 'p05-p2p-'.strtolower($tag)));
    $pdo->exec('UPDATE workspace_modules SET enabled='.(int) $ids['p2p'].' WHERE workspace_id=1 AND module_key=\'p2p\'');
    sd_flush_modules();
    $ids['p2p'] = null;

    $freePur = $createdPurchases['purchase_preinvoice_goods'];
    ShellFormDomain::delete('draft', 'purchase', 1, $cid, 1, $freePur);
    if ((int) $pdo->query("SELECT COUNT(*) FROM acc_purchase_docs WHERE id=$freePur")->fetchColumn() !== 0) {
        sd_fail('plain purchase draft was not deleted');
    }

    $linkedPo = $createdPurchases['purchase_order_goods'];
    $pdo->prepare('INSERT INTO erp_p2p_vendor_bills (workspace_id,company_id,purchase_order_id,supplier_id,supplier_invoice_no,invoice_date,payload_hash,status,canonical_doc_id,total_amount,submitted_by,created_at,updated_at) VALUES (1,?,?,?,?,?,?,\'pending\',NULL,0,1,NOW(),NOW())')
        ->execute([$cid, $linkedPo, $supplier, $tag, date('Y-m-d'), hash('sha256', $tag)]);
    sd_expect('پیوند تطبیق خرید', static fn () => ShellFormDomain::delete('draft', 'purchase', 1, $cid, 1, $linkedPo));

    $postedPur = $createdPurchases['purchase_invoice_goods'];
    $pdo->prepare("INSERT INTO acc_inventory_receipts (workspace_id,company_id,receipt_no,receipt_date,warehouse_id,source_type,purchase_doc_id,supplier_id,status,created_at,updated_at) VALUES (1,?,?,?,?, 'purchase',?,?,'posted',NOW(),NOW())")
        ->execute([$cid, $tag.'-RCP', date('Y-m-d'), $warehouse, $postedPur, $supplier]);
    sd_expect('رسید قطعی انبار', static fn () => ShellFormDomain::delete('draft', 'purchase', 1, $cid, 1, $postedPur));

    $finalPur = $createdPurchases['purchase_contract_goods'];
    $pdo->prepare("UPDATE acc_purchase_docs SET workflow_status='final' WHERE id=?")->execute([$finalPur]);
    sd_expect('فقط سند موقت قابل حذف است', static fn () => ShellFormDomain::delete('draft', 'purchase', 1, $cid, 1, $finalPur));

    $pdo->prepare("INSERT INTO acc_accounts (workspace_id,company_id,code,name,account_type,nature,allow_posting,active,created_at,updated_at) VALUES
        (1,?,'1101','صندوق','asset','debit',1,1,NOW(),NOW()),
        (1,?,'4101','فروش','revenue','credit',1,1,NOW(),NOW())")->execute([$cid, $cid]);
    $accounts = $pdo->query("SELECT id FROM acc_accounts WHERE company_id=$cid AND code IN ('1101','4101') ORDER BY code")->fetchAll(PDO::FETCH_COLUMN);
    if (count($accounts) < 2) {
        sd_fail('seeded posting accounts missing');
    }
    $voucher = ShellFormDomain::save('draft', 'voucher', 1, $cid, 1, [
        'voucher_date' => date('Y-m-d'), 'voucher_type' => 'general', 'description' => $tag,
        'lines' => [
            ['account_id' => (int) $accounts[0], 'debit' => 100, 'credit' => 0],
            ['account_id' => (int) $accounts[1], 'debit' => 0, 'credit' => 100],
        ],
    ], null, 'p05-vch-'.strtolower($tag));
    if ((string) $pdo->query("SELECT status FROM acc_vouchers WHERE id=$voucher")->fetchColumn() !== 'draft') {
        sd_fail('voucher was not stored as draft');
    }
    ShellFormDomain::delete('draft', 'voucher', 1, $cid, 1, $voucher);
    if ((int) $pdo->query("SELECT COUNT(*) FROM acc_vouchers WHERE id=$voucher")->fetchColumn() !== 0) {
        sd_fail('draft voucher was not deleted');
    }
    $postedVoucher = ShellFormDomain::save('draft', 'voucher', 1, $cid, 1, [
        'voucher_date' => date('Y-m-d'), 'description' => $tag.' posted',
        'lines' => [
            ['account_id' => (int) $accounts[0], 'debit' => 50, 'credit' => 0],
            ['account_id' => (int) $accounts[1], 'debit' => 0, 'credit' => 50],
        ],
    ], null, 'p05-vch2-'.strtolower($tag));
    $pdo->prepare("UPDATE acc_vouchers SET status='final' WHERE id=?")->execute([$postedVoucher]);
    sd_expect('فقط پیش‌نویس سند حسابداری قابل حذف است', static fn () => ShellFormDomain::delete('draft', 'voucher', 1, $cid, 1, $postedVoucher));

    if ((int) $pdo->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn() !== $seedInv
        || (string) $pdo->query("SELECT workflow_status FROM acc_sales_docs WHERE document_no='INV-1' LIMIT 1")->fetchColumn() !== $seedInvStatus) {
        sd_fail('seed invoice INV-1 changed');
    }
} catch (Throwable $e) {
    $cleanup();
    InProcessKernel::clearScope();
    fwrite(STDERR, 'FAIL: '.$e->getMessage().' @ '.$e->getFile().':'.$e->getLine()."\n");
    exit(1);
}
$cleanup();
InProcessKernel::clearScope();
if ((int) $pdo->query("SELECT COUNT(*) FROM companies WHERE name LIKE 'P05T%'")->fetchColumn() !== 0) {
    fwrite(STDERR, "FAIL: fixture company was not removed\n");
    exit(1);
}
echo "SHELL SALES PURCHASE DRAFT TEST: PASS\n";
