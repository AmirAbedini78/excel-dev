<?php
/**
 * P23 / ED-RC1-001 — TR-1 and TR-2 through shell propose → approve → execute.
 * Proposals use ShellFormDomain; transitions use RootAppGateway (same as /api/aibridge/operations/proposals/*).
 * Maker/checker domain steps use ShellProposalWorkflow with explicit excel users.
 * Database: exceldev_p23_rc1 only (refuses exceldev_sor).
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$configPath = getenv('EXCELDEV_CONFIG_PATH') ?: $root.'/tests/harness/p23_rc1_config.php';
if (! is_file($configPath)) {
    fwrite(STDERR, "FAIL: P23 disposable config missing\n");
    exit(1);
}
$cfgBoot = require $configPath;
$dbName = getenv('P23_DB_NAME') ?: (string) ($cfgBoot['db']['database'] ?? '');
if ($dbName === 'exceldev_sor' || $dbName === '') {
    fwrite(STDERR, "FAIL: P23 shell RC1 test refuses exceldev_sor\n");
    exit(1);
}
putenv('EXCELDEV_CONFIG_PATH='.$configPath);
putenv('EXCELDEV_DB_DATABASE='.$dbName);

require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Modules\AiBridge\Support\SorPostingProposeInput;

function p23_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

/** @param array{erpsmart_user_id:int,workspace_id:int,company_id:int} $actor */
function p23_scope(Modules\AiBridge\Services\RootAppGateway $gateway, array $actor, callable $fn): mixed
{
    $payload = $gateway->scoped($actor, static function (array $scope) use ($fn): array {
        $result = $fn(pdo(), $scope);

        return is_array($result) ? $result : ['_value' => $result];
    });
    if (array_key_exists('_value', $payload) && count($payload) === 2 && isset($payload['transport'])) {
        return $payload['_value'];
    }

    return $payload;
}

/**
 * @param  array<string, mixed>  $makerScope
 * @param  array<string, mixed>  $checkerScope
 */
function p23_shell_post(
    Modules\AiBridge\Services\RootAppGateway $gateway,
    array $actor,
    array $makerScope,
    array $checkerScope,
    string $tool,
    int $record,
    array $input,
    string $approveKey,
    string $execKey,
    ?callable $afterApprove = null,
    ?array $execScope = null,
): array {
    $execScope ??= $checkerScope;

    return $gateway->scoped($actor, static function () use ($gateway, $actor, $makerScope, $checkerScope, $execScope, $tool, $record, $input, $approveKey, $execKey, $afterApprove): array {
        $pdo = pdo();
        InProcessKernel::useScope($makerScope);
        $wid = (int) $makerScope['workspace_id'];
        $cid = (int) $makerScope['company_id'];
        $makerUid = (int) $makerScope['excel_user_id'];
        if (str_starts_with($tool, 'shell_')) {
            $input = SorPostingProposeInput::normalize($tool, $input, $wid, $cid, $record);
        }
        $proposalId = (int) ShellFormDomain::action('posting.propose', $tool, $wid, $cid, $makerUid, $record, $input)['id'];

        $detail = $gateway->proposalDetail($proposalId, $actor);
        $approved = $gateway->transitionProposal('approve', $proposalId, $actor, (int) ($detail['row_version'] ?? 1), $approveKey);
        if (($approved['executed'] ?? true) === true) {
            p23_fail("proposal approve executed domain for {$tool}");
        }
        if ($afterApprove !== null) {
            $afterApprove();
        }

        $execScope['erpsmart_user_id'] = $actor['erpsmart_user_id'];
        $executed = ShellProposalWorkflow::transition($pdo, $execScope, 'execute', $proposalId, (int) ($approved['row_version'] ?? 2), $execKey);
        if (($executed['executed'] ?? false) !== true && ($executed['replay'] ?? false) !== true) {
            p23_fail("execute failed for {$tool}");
        }

        return $executed + ['proposal_id' => $proposalId];
    });
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
if (! $gateway->available()) {
    p23_fail('root kernel not mounted');
}

foreach ([
    'shell_inventory_receipt' => ['accepted_qty', 'lines'],
    'shell_p2p_submit_bill' => ['bill_line_quantity', 'lines'],
] as $tool => $requiredKeys) {
  $fields = SorPostingProposeInput::fieldNames($tool);
  foreach ($requiredKeys as $key) {
    if (! in_array($key, $fields, true)) {
      p23_fail("SorPostingProposeInput missing {$key} for {$tool}");
    }
  }
}
$sorReadSource = (string) file_get_contents($root.'/erpsmart/modules/AiBridge/app/Resources/SorReadResource.php');
foreach (['accepted_qty', 'rejected_qty', 'bill_line_quantity'] as $uiKey) {
    if (! str_contains($sorReadSource, "'{$uiKey}'")) {
        p23_fail("SorReadResource shell propose UI missing field {$uiKey}");
    }
}

/** Wipe disposable company transactions; keep master data and shell binding from prepare. */
function p23_wipe_company_transactions(PDO $pdo, int $cid, int $wid): void
{
    $pdo->exec('DELETE FROM shell_proposal_transitions');
    $pdo->exec('DELETE FROM ai_action_proposals WHERE workspace_id='.(int) $wid);
    $skip = [
        'companies', 'acc_parties', 'acc_items', 'acc_accounts', 'acc_warehouses', 'acc_cash_accounts',
        'acc_fiscal_years', 'acc_units', 'acc_module_settings', 'acc_period_closes',
        'shell_actor_bindings', 'erp_ar_company_maps', 'erp_ap_company_maps', 'erp_company_profiles',
    ];
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ($pdo->query('SELECT TABLE_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND COLUMN_NAME=\'company_id\'')->fetchAll(PDO::FETCH_COLUMN) as $table) {
        if (in_array($table, $skip, true)) {
            continue;
        }
        $pdo->exec("DELETE FROM `$table` WHERE company_id=".(int) $cid);
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
}

$GLOBALS['p23_cleanup'] = null;
$bindingRows = $gateway->bindings(1);
$binding = null;
foreach ($bindingRows as $row) {
    if (($row['usable'] ?? false) === true && ($row['binding_status'] ?? '') === 'active') {
        $binding = $row;
        break;
    }
}
if ($binding === null) {
    foreach ($bindingRows as $row) {
        if (($row['binding_status'] ?? '') === 'active') {
            $binding = $row;
            break;
        }
    }
}
if ($binding === null) {
    p23_fail('no active shell_actor_bindings for erpsmart user 1; run tests/harness/p23_rc1_disposable_prepare.php');
}

$erpsmartUser = 1;
$wid = (int) ($binding['workspace_id'] ?? 0);
$cid = (int) ($binding['company_id'] ?? 0);
$makerExcel = (int) ($binding['excel_user_id'] ?? 0);
if ($wid < 1 || $cid < 1 || $makerExcel < 1) {
    p23_fail('invalid shell_actor_bindings row from prepare');
}

$actor = ['erpsmart_user_id' => $erpsmartUser, 'workspace_id' => $wid, 'company_id' => $cid];
$seed = p23_scope($gateway, $actor, static function (PDO $pdo) use ($dbName, $wid, $cid, $makerExcel): array {
    if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== $dbName) {
        p23_fail('wrong database connected; expected '.$dbName);
    }
    p23_wipe_company_transactions($pdo, $cid, $wid);

    $checkerExcel = (int) $pdo->query("SELECT id FROM users WHERE email='p23-checker@example.test' LIMIT 1")->fetchColumn();
    $approverExcel = (int) $pdo->query("SELECT id FROM users WHERE email='p23-approver@example.test' LIMIT 1")->fetchColumn();
    if ($checkerExcel < 1 || $approverExcel < 1) {
        p23_fail('p23-checker or p23-approver missing; run p23_rc1_disposable_prepare.php');
    }
    if ($makerExcel === $checkerExcel) {
        p23_fail('maker and checker must differ');
    }

    $warehouse = (int) $pdo->query("SELECT id FROM acc_warehouses WHERE workspace_id=$wid AND company_id=$cid AND code='WH-1' LIMIT 1")->fetchColumn();
    $cash = (int) $pdo->query("SELECT id FROM acc_cash_accounts WHERE workspace_id=$wid AND company_id=$cid AND code='BNK-1' LIMIT 1")->fetchColumn();
    $supplier = (int) $pdo->query("SELECT id FROM acc_parties WHERE workspace_id=$wid AND company_id=$cid AND code='S-200' LIMIT 1")->fetchColumn();
    $customer = (int) $pdo->query("SELECT id FROM acc_parties WHERE workspace_id=$wid AND company_id=$cid AND code='C-100' LIMIT 1")->fetchColumn();
    $item = (int) $pdo->query("SELECT id FROM acc_items WHERE workspace_id=$wid AND company_id=$cid AND code='SKU-1' LIMIT 1")->fetchColumn();
    foreach (['warehouse' => $warehouse, 'cash' => $cash, 'supplier' => $supplier, 'customer' => $customer, 'item' => $item] as $label => $id) {
        if ($id < 1) {
            p23_fail("prepare seed missing {$label}");
        }
    }

    $GLOBALS['p23_cleanup'] = static function () use ($pdo, $cid, $wid): void {
        p23_wipe_company_transactions($pdo, $cid, $wid);
    };

    return [
        'wid' => $wid,
        'cid' => $cid,
        'maker_excel' => $makerExcel,
        'checker_excel' => $checkerExcel,
        'approver_excel' => $approverExcel,
        'erpsmart_user_id' => 1,
        'warehouse' => $warehouse,
        'cash' => $cash,
        'supplier' => $supplier,
        'customer' => $customer,
        'item' => $item,
    ];
});

$wid = (int) $seed['wid'];
$cid = (int) $seed['cid'];
$makerExcel = (int) $seed['maker_excel'];
$checkerExcel = (int) $seed['checker_excel'];
$approverExcel = (int) $seed['approver_excel'];
$erpsmartUser = (int) $seed['erpsmart_user_id'];
$actor = ['erpsmart_user_id' => $erpsmartUser, 'workspace_id' => $wid, 'company_id' => $cid];

$perms = static fn (int $uid) => p23_scope($gateway, $actor, static fn (PDO $pdo): array => array_column(
    $pdo->query("SELECT p.permission_key FROM workspace_members m JOIN workspace_role_permissions rp ON rp.role_id=m.role_id JOIN workspace_permissions p ON p.id=rp.permission_id WHERE m.workspace_id=$wid AND m.user_id=$uid")->fetchAll(),
    'permission_key'
));

$makerScope = ['workspace_id' => $wid, 'company_id' => $cid, 'excel_user_id' => $makerExcel, 'erpsmart_user_id' => $erpsmartUser, 'permissions' => $perms($makerExcel)];
$checkerScope = ['workspace_id' => $wid, 'company_id' => $cid, 'excel_user_id' => $checkerExcel, 'erpsmart_user_id' => $erpsmartUser, 'permissions' => $perms($checkerExcel)];
$approverScope = ['workspace_id' => $wid, 'company_id' => $cid, 'excel_user_id' => $approverExcel, 'erpsmart_user_id' => $erpsmartUser, 'permissions' => $perms($approverExcel)];

if ($checkerExcel < 1 || $makerExcel === $checkerExcel) {
    p23_fail('maker/checker excel users not seeded');
}

$tag = 'P23RC1'.strtoupper(bin2hex(random_bytes(2)));
$docDate = '2026-11-20';

$count = static fn (string $sql) => (int) p23_scope($gateway, $actor, static fn (PDO $pdo): int => (int) $pdo->query($sql)->fetchColumn());

try {
    $po = (int) p23_scope($gateway, $actor, static function () use ($makerScope, $seed, $docDate, $tag, $wid, $cid, $makerExcel): int {
        InProcessKernel::useScope($makerScope);

        return (int) ShellFormDomain::save('draft', 'purchase', $wid, $cid, $makerExcel, [
            'party_id' => (int) $seed['supplier'],
            'document_date' => $docDate,
            'doc_type' => 'purchase_order_goods',
            'lines' => [['item_id' => (int) $seed['item'], 'quantity' => 10, 'unit_price' => 1000, 'discount_amount' => 0]],
        ], null, 'p23-tr1-po-'.$tag);
    });

    p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_p2p_approve_order', $po, [], 'p23-tr1-po-ap', 'p23-tr1-po-ex');

    $poLine = (int) p23_scope($gateway, $actor, static fn (PDO $pdo): int => (int) $pdo->query("SELECT id FROM acc_purchase_lines WHERE purchase_doc_id=$po ORDER BY id LIMIT 1")->fetchColumn());

    $stockBeforeGr = $count("SELECT COUNT(*) FROM acc_stock_movements WHERE company_id=$cid AND source_type='inventory_receipt'");
    $grVouchersBefore = $count("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid AND source_type LIKE '%receipt%'");

    p23_shell_post(
        $gateway,
        $actor,
        $makerScope,
        $checkerScope,
        'shell_inventory_receipt',
        $po,
        [
            'warehouse_id' => (int) $seed['warehouse'],
            'receipt_date' => $docDate,
            'accepted_qty' => '6.0000',
            'rejected_qty' => '0',
        ],
        'p23-tr1-gr-ap',
        'p23-tr1-gr-ex',
        static function () use ($count, $stockBeforeGr, $grVouchersBefore, $cid): void {
            if ($count("SELECT COUNT(*) FROM acc_stock_movements WHERE company_id=$cid AND source_type='inventory_receipt'") !== $stockBeforeGr
                || $count("SELECT COUNT(*) FROM acc_vouchers WHERE company_id=$cid AND source_type LIKE '%receipt%'") !== $grVouchersBefore) {
                p23_fail('TR-1 GR approve alone posted stock or GL');
            }
        }
    );

    $postInvoice = static function (string $invNo, string $qty, string $pfx) use ($gateway, $actor, $makerScope, $checkerScope, $approverScope, $po, $poLine, $docDate, $wid, $cid, $makerExcel): int {
        $billId = (int) p23_scope($gateway, $actor, static function (PDO $pdo) use ($makerScope, $checkerScope, $po, $invNo, $docDate, $qty, $pfx, $wid, $cid, $makerExcel, $gateway, $actor): int {
            InProcessKernel::useScope($makerScope);
            $billInput = [
                'invoice_no' => $invNo,
                'invoice_date' => $docDate,
                'bill_line_quantity' => $qty,
            ];
            $billInput = SorPostingProposeInput::normalize('shell_p2p_submit_bill', $billInput, $wid, $cid, $po);
            $proposalId = (int) ShellFormDomain::action('posting.propose', 'shell_p2p_submit_bill', $wid, $cid, $makerExcel, $po, $billInput)['id'];
            $detail = $gateway->proposalDetail($proposalId, $actor);
            $approved = $gateway->transitionProposal('approve', $proposalId, $actor, (int) ($detail['row_version'] ?? 1), $pfx.'-sb-ap');
            ShellProposalWorkflow::transition($pdo, $makerScope, 'execute', $proposalId, (int) ($approved['row_version'] ?? 2), $pfx.'-sb-ex');

            return (int) $pdo->query('SELECT id FROM erp_p2p_vendor_bills WHERE company_id='.$cid.' AND supplier_invoice_no='.$pdo->quote($invNo))->fetchColumn();
        });

        p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_p2p_approve_bill', $billId, [], $pfx.'-mt-ap', $pfx.'-mt-ex', null, $checkerScope);
        $invoiceId = (int) p23_scope($gateway, $actor, static fn (PDO $pdo): int => (int) $pdo->query("SELECT id FROM acc_purchase_docs WHERE company_id=$cid AND party_invoice_no=".$pdo->quote($invNo)." AND doc_type='purchase_invoice_goods' ORDER BY id DESC LIMIT 1")->fetchColumn());
        p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_validate_purchase_invoice', $invoiceId, [], $pfx.'-vl-ap', $pfx.'-vl-ex', null, $makerScope);
        p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_approve_purchase_invoice', $invoiceId, [], $pfx.'-ap-ap', $pfx.'-ap-ex', null, $approverScope);
        p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_post_purchase_invoice', $invoiceId, [], $pfx.'-ps-ap', $pfx.'-ps-ex', null, $makerScope);

        return $invoiceId;
    };

    $inv4 = $postInvoice('RC1-TR1-INV-4', '4.0000', 'p23-inv4');
    $inv2 = $postInvoice('RC1-TR1-INV-2', '2.0000', 'p23-inv2');

    $out6000 = p23_scope($gateway, $actor, static fn (): array => ApPostingDomain::supplierOutstanding($wid, $cid, (int) $seed['supplier']));
    if (($out6000['outstanding'] ?? '') !== '6000.00') {
        p23_fail('TR-1 expected AP outstanding 6000.00 got '.json_encode($out6000, JSON_UNESCAPED_UNICODE));
    }

    $pay = static function (string $amount, string $pfx) use ($gateway, $actor, $makerScope, $checkerScope, $seed, $docDate, $wid, $cid, $makerExcel, $checkerExcel): int {
        $payment = (int) p23_scope($gateway, $actor, static function () use ($makerScope, $seed, $amount, $docDate, $pfx, $wid, $cid, $makerExcel): int {
            InProcessKernel::useScope($makerScope);

            return (int) ShellFormDomain::save('draft', 'ap_payment', $wid, $cid, $makerExcel, [
                'party_id' => (int) $seed['supplier'],
                'cash_account_id' => (int) $seed['cash'],
                'payment_method' => 'bank_transfer',
                'payment_date' => $docDate,
                'amount' => (float) $amount,
                'description' => $pfx,
            ], null, $pfx.'-draft');
        });
        p23_scope($gateway, $actor, static function () use ($checkerScope, $wid, $cid, $checkerExcel, $payment): void {
            InProcessKernel::useScope($checkerScope);
            ShellFormDomain::action('treasury.ap_payment_confirm', 'erp_ap_payments', $wid, $cid, $checkerExcel, $payment, []);
        });
        p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_post_ap_payment', $payment, [], $pfx.'-pap', $pfx.'-pex');

        return $payment;
    };

    $pay1 = $pay('2500.00', 'p23-pay1');
    p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_allocate_ap_payment', $pay1, [
        'invoice_doc_id' => $inv4, 'amount' => '2500.00',
    ], 'p23-alc1-ap', 'p23-alc1-ex');

    $mid = p23_scope($gateway, $actor, static fn (): array => ApPostingDomain::invoiceOutstanding($wid, $cid, $inv4));
    if (($mid['outstanding'] ?? '') !== '1500.00') {
        p23_fail('TR-1 expected inv4 outstanding 1500.00 got '.json_encode($mid));
    }

    $pay2 = $pay('3500.00', 'p23-pay2');
    p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_allocate_ap_payment', $pay2, [
        'invoice_doc_id' => $inv4, 'amount' => '1500.00',
    ], 'p23-alc2a-ap', 'p23-alc2a-ex');
    p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_allocate_ap_payment', $pay2, [
        'invoice_doc_id' => $inv2, 'amount' => '2000.00',
    ], 'p23-alc2b-ap', 'p23-alc2b-ex');

    $finalAp = p23_scope($gateway, $actor, static fn (): array => ApPostingDomain::supplierOutstanding($wid, $cid, (int) $seed['supplier']));
    if (($finalAp['outstanding'] ?? '') !== '0.00') {
        p23_fail('TR-1 expected final AP 0.00 got '.json_encode($finalAp));
    }

    $stock = $count("SELECT COUNT(*) FROM acc_stock_movements WHERE workspace_id=$wid AND company_id=$cid AND source_type='inventory_receipt'");
    $grV = $count("SELECT COUNT(*) FROM acc_vouchers WHERE workspace_id=$wid AND company_id=$cid AND source_type LIKE '%receipt%'");
    if ($stock !== 1 || $grV !== 0) {
        p23_fail("TR-1 stock/gl check failed stock=$stock gr_vouchers=$grV");
    }

    fwrite(STDOUT, "PASS: TR-1 shell path outstanding_after_ap=6000.00 outstanding_final=0.00 stock_movements=1 receipt_gl_vouchers=0\n");

    p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_inventory_receipt', $po, [
        'warehouse_id' => (int) $seed['warehouse'],
        'receipt_date' => $docDate,
        'accepted_qty' => '4.0000',
        'rejected_qty' => '0',
    ], 'p23-tr2-bal-gr-ap', 'p23-tr2-bal-gr-ex');

    $so = (int) p23_scope($gateway, $actor, static function () use ($makerScope, $seed, $docDate, $tag, $wid, $cid, $makerExcel): int {
        InProcessKernel::useScope($makerScope);

        return (int) ShellFormDomain::save('draft', 'sales', $wid, $cid, $makerExcel, [
            'party_id' => (int) $seed['customer'],
            'document_date' => $docDate,
            'lines' => [['item_id' => (int) $seed['item'], 'quantity' => 10, 'unit_price' => 100, 'discount_amount' => 0, 'tax_percent' => 0]],
        ], null, 'p23-tr2-so-'.$tag);
    });

    p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_confirm_sales_order', $so, [], 'p23-tr2-cfm-ap', 'p23-tr2-cfm-ex');
    p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_reserve_sales_stock', $so, ['warehouse_id' => (int) $seed['warehouse']], 'p23-tr2-rsv-ap', 'p23-tr2-rsv-ex');
    p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_deliver_sales_stock', $so, [
        'warehouse_id' => (int) $seed['warehouse'],
        'delivery_date' => $docDate,
    ], 'p23-tr2-dlv-ap', 'p23-tr2-dlv-ex');

    $deliveryId = (int) p23_scope($gateway, $actor, static fn (PDO $pdo): int => (int) $pdo->query("SELECT id FROM acc_sales_deliveries WHERE company_id=$cid AND sales_doc_id=$so ORDER BY id DESC LIMIT 1")->fetchColumn());
    $invoice = (int) p23_scope($gateway, $actor, static function () use ($makerScope, $wid, $cid, $makerExcel, $deliveryId): int {
        InProcessKernel::useScope($makerScope);

        return (int) ShellFormDomain::action('sales.invoice_draft', 'acc_sales_deliveries', $wid, $cid, $makerExcel, $deliveryId, [])['id'];
    });

    $net = (string) p23_scope($gateway, $actor, static fn (PDO $pdo): string => (string) $pdo->query("SELECT net_total FROM acc_sales_docs WHERE id=$invoice")->fetchColumn());
    if ($net !== '1000.00') {
        p23_fail("TR-2 expected invoice net 1000.00 got $net");
    }

    p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_post_sales_invoice', $invoice, [], 'p23-tr2-ar-ap', 'p23-tr2-ar-ex');

    $recv = static function (string $amount, string $pfx) use ($gateway, $actor, $makerScope, $checkerScope, $seed, $docDate, $wid, $cid, $makerExcel, $checkerExcel): int {
        $receipt = (int) p23_scope($gateway, $actor, static function () use ($makerScope, $seed, $amount, $docDate, $pfx, $wid, $cid, $makerExcel): int {
            InProcessKernel::useScope($makerScope);

            return (int) ShellFormDomain::save('draft', 'ar_receipt', $wid, $cid, $makerExcel, [
                'party_id' => (int) $seed['customer'],
                'cash_account_id' => (int) $seed['cash'],
                'payment_method' => 'bank_transfer',
                'receipt_date' => $docDate,
                'amount' => (float) $amount,
                'description' => $pfx,
            ], null, $pfx.'-draft');
        });
        p23_scope($gateway, $actor, static function () use ($checkerScope, $wid, $cid, $checkerExcel, $receipt): void {
            InProcessKernel::useScope($checkerScope);
            ShellFormDomain::action('treasury.ar_receipt_confirm', 'erp_ar_receipts', $wid, $cid, $checkerExcel, $receipt, []);
        });
        p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_post_ar_receipt', $receipt, [], $pfx.'-rap', $pfx.'-rex');

        return $receipt;
    };

    $r1 = $recv('400.00', 'p23-r400');
    p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_allocate_ar_receipt', $r1, [
        'invoice_doc_id' => $invoice, 'amount' => '400.00',
    ], 'p23-a400-ap', 'p23-a400-ex');
    $openMid = (string) (p23_scope($gateway, $actor, static fn (): array => ArSettlementDomain::invoiceSettlementStatus($wid, $cid, $invoice))['open_amount'] ?? '');
    if ($openMid !== '600.00') {
        p23_fail("TR-2 expected open 600.00 after 400 receipt got $openMid");
    }

    $r2 = $recv('600.00', 'p23-r600');
    p23_shell_post($gateway, $actor, $makerScope, $checkerScope, 'shell_allocate_ar_receipt', $r2, [
        'invoice_doc_id' => $invoice, 'amount' => '600.00',
    ], 'p23-a600-ap', 'p23-a600-ex');

    $finalAr = (string) (p23_scope($gateway, $actor, static fn (): array => ArSettlementDomain::invoiceSettlementStatus($wid, $cid, $invoice))['open_amount'] ?? '');
    if ($finalAr !== '0.00') {
        p23_fail("TR-2 expected final AR open 0.00 got $finalAr");
    }

    fwrite(STDOUT, "PASS: TR-2 shell path invoice_net=1000.00 outstanding_final=0.00\n");
    fwrite(STDOUT, "PASS: approval_without_execute proven on TR-1 GR (stock/GL unchanged after approve)\n");
    fwrite(STDOUT, "PASS: php_shell_rc1_tr_path_test.php database={$dbName}\n");
    fwrite(STDOUT, "NOTE: P23 scope is TR-1/TR-2 shell path only; full RC1 (MF-1/SYS-1/OPS-1) not claimed; production NOT_DEPLOYED\n");
    if (is_callable($GLOBALS['p23_cleanup'] ?? null)) {
        try {
            ($GLOBALS['p23_cleanup'])();
        } catch (Throwable $cleanupError) {
            fwrite(STDERR, 'WARN: cleanup failed: '.$cleanupError->getMessage()."\n");
        }
    }
} catch (Throwable $e) {
    p23_fail($e->getMessage());
}