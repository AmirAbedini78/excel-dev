<?php
/**
 * Catalog of operational domain operations that ShellProposalWorkflow may execute.
 * Proposing only stores an ai_action_proposals row. Execution calls the owning domain service
 * with the mapped actor and keeps that service's own Maker/Checker and validation rules.
 */
final class ShellPostingDomain
{
    /**
     * tool => [table, label, permissions, module, effect, atomic]
     * atomic: the domain method joins an open transaction.
     */
    public const OPERATIONS = [
        'shell_confirm_sales_order' => ['acc_sales_docs', 'تأیید سفارش فروش', ['accounting.sales.manage'], 'finance', 'sales_order', false],
        'shell_reserve_sales_stock' => ['acc_sales_docs', 'رزرو موجودی فروش', ['accounting.sales.manage'], 'finance', 'stock_reservation', true],
        'shell_deliver_sales_stock' => ['acc_sales_docs', 'حواله خروج فروش', ['accounting.sales.manage'], 'finance', 'stock', true],
        'shell_post_sales_invoice' => ['acc_sales_docs', 'ثبت قطعی فاکتور فروش', ['accounting.vouchers.manage'], 'finance', 'gl', false],
        'shell_validate_purchase_invoice' => ['acc_purchase_docs', 'اعتبارسنجی فاکتور خرید', ['accounting.purchase.manage'], 'finance', 'ap_workflow', false],
        'shell_approve_purchase_invoice' => ['acc_purchase_docs', 'تأیید فاکتور خرید', ['accounting.purchase.manage'], 'finance', 'ap_workflow', false],
        'shell_post_purchase_invoice' => ['acc_purchase_docs', 'ثبت قطعی فاکتور خرید', ['accounting.vouchers.manage'], 'finance', 'gl', false],
        'shell_post_ar_receipt' => ['erp_ar_receipts', 'ثبت قطعی دریافت', ['accounting.vouchers.manage', 'accounting.treasury.manage'], 'finance', 'gl_cash', false],
        'shell_reverse_ar_receipt' => ['erp_ar_receipts', 'برگشت دریافت ثبت‌شده', ['accounting.vouchers.manage'], 'finance', 'gl_cash', false],
        'shell_allocate_ar_receipt' => ['erp_ar_receipts', 'تخصیص دریافت به فاکتور', ['accounting.treasury.manage'], 'finance', 'settlement', false],
        'shell_post_ap_payment' => ['erp_ap_payments', 'ثبت قطعی پرداخت', ['accounting.vouchers.manage', 'accounting.treasury.manage'], 'finance', 'gl_cash', false],
        'shell_allocate_ap_payment' => ['erp_ap_payments', 'تخصیص پرداخت به فاکتور خرید', ['accounting.treasury.manage'], 'finance', 'settlement', false],
        'shell_reverse_ap_invoice' => ['acc_purchase_docs', 'برگشت فاکتور خرید ثبت‌شده', ['accounting.vouchers.manage'], 'finance', 'gl', false],
        'shell_inventory_receipt' => ['acc_purchase_docs', 'رسید انبار خرید', ['inventory.manage'], 'inventory', 'stock', true],
        'shell_create_check' => ['acc_cash_accounts', 'ثبت چک', ['accounting.treasury.manage'], 'finance', 'check', true],
        'shell_transition_check' => ['acc_checks', 'تغییر وضعیت چک', ['accounting.treasury.manage'], 'finance', 'check', true],
        'shell_reverse_inventory_movement' => ['acc_stock_movements', 'برگشت حرکت موجودی', ['inventory.manage'], 'inventory', 'stock', true],
        'shell_p2p_approve_order' => ['acc_purchase_docs', 'تأیید سفارش خرید', ['accounting.purchase.manage'], 'finance', 'p2p_order', false],
        'shell_p2p_submit_bill' => ['acc_purchase_docs', 'ارسال صورتحساب تأمین‌کننده', ['accounting.purchase.manage'], 'finance', 'p2p_bill', false],
        'shell_p2p_approve_bill' => ['erp_p2p_vendor_bills', 'تأیید صورتحساب تأمین‌کننده', ['accounting.purchase.manage'], 'finance', 'p2p_match', false],
        'shell_p2p_reject_bill' => ['erp_p2p_vendor_bills', 'رد صورتحساب تأمین‌کننده', ['accounting.purchase.manage'], 'finance', 'p2p_reject', false],
        'shell_p2p_amend_bill' => ['erp_p2p_vendor_bills', 'اصلاح صورتحساب ردشده', ['accounting.purchase.manage'], 'finance', 'p2p_amend', false],
        'shell_mf_approve_order' => ['erp_mf_production_orders', 'تأیید دستور تولید', ['production.manage'], 'production', 'mf_order', false],
        'shell_mf_release_order' => ['erp_mf_production_orders', 'آزادسازی دستور تولید', ['production.manage'], 'production', 'stock_reservation', false],
        'shell_mf_issue_materials' => ['erp_mf_production_orders', 'صدور مواد تولید', ['production.manage'], 'production', 'stock', false],
        'shell_mf_record_qc' => ['erp_mf_production_orders', 'ثبت کنترل کیفیت', ['production.manage'], 'production', 'mf_qc', false],
        'shell_mf_record_scrap' => ['erp_mf_production_orders', 'ثبت ضایعات تولید', ['production.manage'], 'production', 'mf_scrap', false],
        'shell_mf_receive_fg' => ['erp_mf_production_orders', 'رسید کالای ساخته‌شده', ['production.manage'], 'production', 'stock', false],
        'shell_mf_close_order' => ['erp_mf_production_orders', 'بستن دستور تولید', ['production.manage'], 'production', 'mf_order', false],
        'shell_mf_record_work_op' => ['erp_mf_production_orders', 'ثبت عملیات کارگاهی', ['production.manage'], 'production', 'mf_work_op', false],
        'shell_approve_bom' => ['erp_production_boms', 'تأیید فرمول ساخت', ['production.manage'], 'production', 'mf_bom', false],
        'shell_post_voucher' => ['acc_vouchers', 'ثبت قطعی سند دستی', ['accounting.vouchers.manage'], 'finance', 'gl', false],
        'shell_close_fiscal_year' => ['acc_fiscal_years', 'بستن سال مالی', ['accounting.settings.manage'], 'finance', 'period', true],
    ];

    private static array $stockLocks = [];

    public static function releaseStockLocks(PDO $db): void
    {
        foreach (array_unique(self::$stockLocks) as $name) {
            self::unlock($db, $name);
        }
        self::$stockLocks = [];
    }

    public static function applied(array $proposal): bool
    {
        $tool = (string) $proposal['tool_name'];
        $args = json_decode((string) $proposal['arguments_json'], true) ?: [];
        $wid = (int) $proposal['workspace_id'];
        $cid = (int) $proposal['company_id'];
        $row = self::record(self::OPERATIONS[$tool][0], $wid, $cid, (int) ($args['record_id'] ?? 0));

        return self::completed($tool, $wid, $cid, $row, (array) ($args['data'] ?? []), (int) ($proposal['id'] ?? 0)) !== null;
    }

    public static function has(string $tool): bool
    {
        return isset(self::OPERATIONS[$tool]);
    }

    public static function permissions(string $tool): array
    {
        return self::OPERATIONS[$tool][2] ?? [];
    }

    public static function propose(string $tool, int $wid, int $cid, int $uid, int $id, array $input): int
    {
        [$table, $label, $permissions, $module] = self::OPERATIONS[$tool] ?? throw new RuntimeException('invalid_action');
        foreach ([...$permissions, 'ai.use'] as $permission) {
            ShellFormSupport::assertScope($wid, $cid, $uid, $permission);
        }
        self::assertModule($module, $wid);
        $row = self::record($table, $wid, $cid, $id);
        self::assertEligible($tool, $wid, $cid, $row);
        $data = self::data($tool, $wid, $cid, $row, $input);
        $args = [
            'entity' => $table,
            'operation' => $tool,
            'record_id' => $id,
            'fingerprint' => self::fingerprint($table, $wid, $row),
            'data' => $data,
            'proposed_by' => $uid,
        ];

        $db = pdo();
        $lock = 'spp_'.substr(hash('sha256', "$wid:$cid:$tool:$id"), 0, 40);
        self::lock($db, $lock);
        try {
            $st = $db->prepare("SELECT id,arguments_json FROM ai_action_proposals WHERE workspace_id=? AND company_id=? AND tool_name=? AND status IN ('proposed','approved') ORDER BY id DESC");
            $st->execute([$wid, $cid, $tool]);
            foreach ($st->fetchAll() as $open) {
                $prev = json_decode((string) $open['arguments_json'], true) ?: [];
                if ((int) ($prev['record_id'] ?? 0) !== $id) {
                    continue;
                }
                if ($tool === 'shell_create_check' && ($prev['data']['check_no'] ?? '') !== $data['check_no']) {
                    continue;
                }
                if ($tool === 'shell_transition_check' && ($prev['data']['target_status'] ?? '') !== ($data['target_status'] ?? '')) {
                    continue;
                }
                if ($tool === 'shell_p2p_submit_bill' && ($prev['data']['invoice_no'] ?? '') !== $data['invoice_no']) {
                    continue;
                }
                if (in_array($tool, ['shell_mf_record_qc', 'shell_mf_record_scrap', 'shell_mf_record_work_op'], true) && self::canonical($prev['data'] ?? []) !== self::canonical($data)) {
                    continue;
                }
                if (($prev['fingerprint'] ?? '') === $args['fingerprint'] && self::canonical($prev['data'] ?? []) === self::canonical($data)) {
                    return (int) $open['id'];
                }
                throw new RuntimeException('برای این رکورد پیشنهاد باز دیگری (#'.(int) $open['id'].') وجود دارد.');
            }
            $number = $row['document_no'] ?? $row['order_no'] ?? $row['receipt_no'] ?? $row['payment_no'] ?? $row['supplier_invoice_no'] ?? $row['code'] ?? ($data['check_no'] ?? $data['invoice_no'] ?? '#'.$id);
            $db->prepare("INSERT INTO ai_action_proposals (workspace_id,company_id,job_id,tool_name,idempotency_key,arguments_json,summary,risk_level,requires_approval,status,proposed_at,row_version)
                VALUES (?,?,0,?,?,?,?,'high',1,'proposed',NOW(),1)")
                ->execute([$wid, $cid, $tool, 'shell-post-'.bin2hex(random_bytes(16)), json_encode($args, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), mb_substr($label.' — '.$number, 0, 500)]);
            $proposalId = (int) $db->lastInsertId();
            Audit::logForWorkspace($wid, 'shell.proposal.create', 'ai_action_proposals', $proposalId, 'ایجاد پیشنهاد عملیات', null, null, ['tool' => $tool, 'record_id' => $id, 'company_id' => $cid]);

            return $proposalId;
        } finally {
            self::unlock($db, $lock);
        }
    }

    /** Validates a stored proposal against the current record before execution. */
    public static function prepare(array $proposal, bool $allowApplied = false): array
    {
        $tool = (string) $proposal['tool_name'];
        [$table, , , $module] = self::OPERATIONS[$tool] ?? throw new RuntimeException('shell_domain_not_in_slice');
        $wid = (int) $proposal['workspace_id'];
        $cid = (int) $proposal['company_id'];
        $args = json_decode((string) $proposal['arguments_json'], true);
        if (!is_array($args) || ($args['operation'] ?? '') !== $tool || ($args['entity'] ?? '') !== $table || (int) ($args['record_id'] ?? 0) < 1) {
            throw new RuntimeException('invalid_transition');
        }
        self::assertModule($module, $wid);
        $row = self::record($table, $wid, $cid, (int) $args['record_id'], pdo()->inTransaction());
        $data = (array) ($args['data'] ?? []);
        if (!hash_equals((string) ($args['fingerprint'] ?? ''), self::fingerprint($table, $wid, $row))) {
            if (!$allowApplied || self::completed($tool, $wid, $cid, $row, $data, (int) ($proposal['id'] ?? 0)) === null) {
                throw new RuntimeException('record_changed');
            }
        }

        return [$tool, $wid, $cid, $row, $data];
    }

    public static function execute(array $proposal, int $uid, bool $resuming = false): array
    {
        [$tool, $wid, $cid, $row, $data] = self::prepare($proposal, $resuming);
        foreach (self::permissions($tool) as $permission) {
            ShellFormSupport::assertScope($wid, $cid, $uid, $permission);
        }
        $id = (int) $row['id'];
        if (in_array($tool, ['shell_reserve_sales_stock', 'shell_deliver_sales_stock'], true)) {
            $st = pdo()->prepare('SELECT DISTINCT item_id FROM acc_sales_lines WHERE workspace_id=? AND sales_doc_id=?');
            $st->execute([$wid, $id]);
            foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $item) {
                self::$stockLocks[] = sprintf('o2c_res_%d_%d_%d_%d', $wid, $cid, (int) $data['warehouse_id'], (int) $item);
            }
        }
        $key = self::effectKey($wid, $cid, (int) $proposal['id'], $tool, $id);

        if ($resuming && ($done = self::completed($tool, $wid, $cid, $row, $data, (int) $proposal['id']))) {
            $out = $done;
        } else {
            self::assertEligible($tool, $wid, $cid, $row);
            $out = match ($tool) {
                'shell_confirm_sales_order' => self::confirmSales($wid, $cid, $uid, $id),
                'shell_reserve_sales_stock' => SalesDomain::reserveStock($wid, $cid, $uid, ['sales_doc_id' => $id] + $data),
                'shell_deliver_sales_stock' => SalesDomain::deliverStock($wid, $cid, $uid, ['sales_doc_id' => $id, 'idempotency_key' => $key] + $data),
                'shell_post_sales_invoice' => AccountingPostingDomain::postCustomerInvoice($wid, $cid, $uid, $id, $key),
                'shell_validate_purchase_invoice' => ApPostingDomain::validateInvoice($wid, $cid, $uid, $id),
                'shell_approve_purchase_invoice' => ApPostingDomain::approveInvoice($wid, $cid, $uid, $id),
                'shell_post_purchase_invoice' => ApPostingDomain::postSupplierInvoice($wid, $cid, $uid, $id, $key),
                'shell_post_ar_receipt' => self::postReceipt($wid, $cid, $uid, $row, $key),
                'shell_reverse_ar_receipt' => ArSettlementDomain::reverseReceipt($wid, $cid, $uid, $id, (string) ($data['reversal_date'] ?? '')),
                'shell_allocate_ar_receipt' => ArSettlementDomain::allocate($wid, $cid, $uid, $id, (int) ($data['invoice_doc_id'] ?? 0), (string) ($data['amount'] ?? ''), $key),
                'shell_post_ap_payment' => self::postPayment($wid, $cid, $uid, $row),
                'shell_allocate_ap_payment' => ApSettlementDomain::allocate($wid, $cid, $uid, $id, (int) ($data['invoice_doc_id'] ?? 0), (string) ($data['amount'] ?? ''), $key),
                'shell_reverse_ap_invoice' => ApPostingDomain::reversePostedInvoice($wid, $cid, $uid, $id, (string) ($data['reversal_date'] ?? '')),
                'shell_inventory_receipt' => InventoryDomain::createReceipt($wid, $cid, $uid, ['purchase_doc_id' => $id] + $data),
                'shell_create_check' => AiToolRegistry::executeProposal([
                    'workspace_id' => $wid,
                    'company_id' => $cid,
                    'tool_name' => 'create_check',
                    'arguments_json' => json_encode(['cash_account_id' => $id] + $data, JSON_UNESCAPED_UNICODE),
                ], $uid),
                'shell_transition_check' => TreasuryDomain::transitionCheck($wid, $cid, $uid, $id, (string) $data['target_status'], (string) ($data['notes'] ?? '')),
                'shell_reverse_inventory_movement' => InventoryDomain::reverseMovement($wid, $cid, $uid, ['movement_id' => $id, 'idempotency_key' => $key, 'notes' => (string) ($data['notes'] ?? '')]),
                'shell_p2p_approve_order' => self::approveP2pOrder($wid, $cid, $uid, $id),
                'shell_p2p_submit_bill' => PurchaseMatchingDomain::submit($wid, $cid, $uid, $id, (string) $data['invoice_no'], (string) $data['invoice_date'], (array) $data['lines']),
                'shell_p2p_approve_bill' => PurchaseMatchingDomain::approve($wid, $cid, $uid, $id) + ['bill_id' => $id],
                'shell_p2p_reject_bill' => self::rejectP2pBill($wid, $cid, $uid, $id, (string) $data['reason']),
                'shell_p2p_amend_bill' => PurchaseMatchingDomain::amend($wid, $cid, $uid, $id, (string) $data['invoice_date'], (array) $data['lines'], (string) $data['amend_note']),
                'shell_mf_approve_order' => ManufacturingExecutionDomain::approveOrder($wid, $cid, $uid, $id),
                'shell_mf_release_order' => ManufacturingExecutionDomain::releaseOrder($wid, $cid, $uid, $id, $key),
                'shell_mf_issue_materials' => ManufacturingExecutionDomain::issueMaterials($wid, $cid, $uid, $id, (array) $data['lines'], $key),
                'shell_mf_record_qc' => ManufacturingExecutionDomain::recordQc($wid, $cid, $uid, $id, (string) $data['decision'], $data['quantity'], (string) ($data['reason'] ?? ''), $key),
                'shell_mf_record_scrap' => ManufacturingExecutionDomain::recordScrap($wid, $cid, $uid, $id, $data, $key),
                'shell_mf_receive_fg' => ManufacturingExecutionDomain::receiveFinishedGoods($wid, $cid, $uid, $id, $data['quantity'], $key),
                'shell_mf_close_order' => ManufacturingExecutionDomain::closeOrder($wid, $cid, $uid, $id),
                'shell_mf_record_work_op' => ManufacturingExecutionDomain::recordWorkOp($wid, $cid, $uid, $id, $data, $key),
                'shell_approve_bom' => ProductionDomain::approveBom($wid, $cid, $uid, $id),
                'shell_post_voucher' => VoucherDomain::postDraft($wid, $cid, $uid, $id),
                'shell_close_fiscal_year' => FiscalYearDomain::close($wid, $cid, $uid, $id),
            };
        }

        [$route, $resultId] = match ($tool) {
            'shell_deliver_sales_stock' => ['sales-deliveries', (int) ($out['id'] ?? 0)],
            'shell_inventory_receipt' => ['inventory-receipts', (int) ($out['id'] ?? 0)],
            'shell_create_check' => ['acc-checks', (int) ($out['id'] ?? 0)],
            'shell_transition_check' => ['acc-checks', $id],
            'shell_reverse_inventory_movement' => ['stock-movements', self::reverseInventoryResultMovementId($wid, $cid, $row, $out)],
            'shell_post_sales_invoice', 'shell_post_purchase_invoice', 'shell_post_ar_receipt', 'shell_post_ap_payment' => ['vouchers', (int) ($out['voucher_id'] ?? 0)],
            'shell_reverse_ar_receipt', 'shell_allocate_ar_receipt' => ['ar-receipts', $id],
            'shell_allocate_ap_payment' => ['ap-payments', $id],
            'shell_reverse_ap_invoice' => ['purchase-docs', $id],
            'shell_validate_purchase_invoice', 'shell_approve_purchase_invoice', 'shell_p2p_approve_order' => ['purchase-docs', $id],
            'shell_p2p_submit_bill' => ['vendor-bills', (int) ($out['id'] ?? 0)],
            'shell_p2p_approve_bill' => ['purchase-docs', (int) ($out['id'] ?? 0)],
            'shell_p2p_reject_bill', 'shell_p2p_amend_bill' => ['vendor-bills', $id],
            'shell_mf_approve_order', 'shell_mf_release_order', 'shell_mf_issue_materials', 'shell_mf_record_qc', 'shell_mf_record_scrap', 'shell_mf_receive_fg', 'shell_mf_close_order', 'shell_mf_record_work_op' => ['mf-production-orders', $id],
            'shell_approve_bom' => ['production-boms', $id],
            'shell_post_voucher' => ['vouchers', $id],
            'shell_close_fiscal_year' => ['fiscal-years', $id],
            default => ['sales-docs', $id],
        };

        return ['domain' => 'posting', 'operation' => $tool, 'record_id' => $id, 'route' => '/'.$route.'/'.$resultId] + $out;
    }

    private static function confirmSales(int $wid, int $cid, int $uid, int $id): array
    {
        OrderToCashDomain::confirmOrder($wid, $cid, $uid, $id);

        return ['id' => $id, 'status' => 'approved'];
    }

    private static function approveP2pOrder(int $wid, int $cid, int $uid, int $id): array
    {
        PurchaseMatchingDomain::approveOrder($wid, $cid, $uid, $id);

        return ['id' => $id, 'status' => 'approved'];
    }

    private static function rejectP2pBill(int $wid, int $cid, int $uid, int $id, string $reason): array
    {
        PurchaseMatchingDomain::reject($wid, $cid, $uid, $id, $reason);

        return ['id' => $id, 'status' => 'rejected'];
    }

    private static function p2pInvoiceable(int $wid, int $cid, int $id): bool
    {
        foreach (PurchaseMatchingDomain::preview($wid, $cid, $id)['lines'] as $line) {
            if ((float) $line['invoiceable_qty'] > 0) {
                return true;
            }
        }

        return false;
    }

    private static function postReceipt(int $wid, int $cid, int $uid, array $row, string $key): array
    {
        $id = (int) $row['id'];
        self::assertSettlementReady($wid, $cid, $row, (string) $row['receipt_date'], AccountingPostingDomain::companyMap($wid, $cid));
        if ((string) $row['status'] !== 'approved') {
            throw new RuntimeException('فقط رسید تأییدشده قابل ثبت دفتر است.');
        }

        return ArSettlementDomain::postReceipt($wid, $cid, $uid, $id, $key);
    }

    private static function postPayment(int $wid, int $cid, int $uid, array $row): array
    {
        $id = (int) $row['id'];
        self::assertSettlementReady($wid, $cid, $row, (string) $row['payment_date'], ApPostingDomain::companyMap($wid, $cid));
        if ((string) $row['status'] !== 'approved') {
            throw new RuntimeException('فقط پرداخت تأییدشده قابل ثبت دفتر است.');
        }

        return ApSettlementDomain::postPayment($wid, $cid, $uid, $id);
    }

    /** Fails before the domain approval step when the posting itself cannot succeed. */
    private static function assertSettlementReady(int $wid, int $cid, array $row, string $date, ?array $map): void
    {
        if (!$map) {
            throw new RuntimeException('نگاشت حساب‌های شرکت تنظیم نشده است.');
        }
        ArSettlementDomain::resolveCashGl($wid, $cid, (int) $row['cash_account_id']);
        // Read-only pre-check; the lock itself needs an open transaction.
        ShellFormSupport::transaction(static function (PDO $db) use ($wid, $cid, $date) {
            AccountingPostingDomain::assertFiscalOpen($wid, $cid, $date, $db);

            return null;
        });
    }

    private static function completed(string $tool, int $wid, int $cid, array $row, array $data = [], int $proposalId = 0): ?array
    {
        $id = (int) $row['id'];
        $status = (string) ($row['workflow_status'] ?? $row['status'] ?? '');
        $key = $proposalId > 0 ? self::effectKey($wid, $cid, $proposalId, $tool, $id) : '';
        switch ($tool) {
            case 'shell_confirm_sales_order':
                return $status === 'approved' ? ['id' => $id, 'status' => 'approved', 'existing' => true] : null;
            case 'shell_post_ar_receipt':
            case 'shell_post_ap_payment':
                return $status === 'posted' ? ['id' => $id, 'status' => 'posted', 'voucher_id' => (int) $row['voucher_id'], 'existing' => true] : null;
            case 'shell_reverse_ar_receipt':
                return $status === 'reversed' ? ['id' => $id, 'status' => 'reversed', 'reversal_voucher_id' => (int) ($row['reversal_voucher_id'] ?? 0), 'existing' => true] : null;
            case 'shell_allocate_ar_receipt':
                return self::allocationReplay($wid, $cid, 'erp_ar_allocations', $key);
            case 'shell_allocate_ap_payment':
                return self::allocationReplay($wid, $cid, 'erp_ap_allocations', $key);
            case 'shell_reverse_ap_invoice':
                $wf = ApPostingDomain::workflowStatus($wid, $cid, $id);

                return ($wf['status'] ?? '') === 'reversed' ? ['invoice_doc_id' => $id, 'status' => 'reversed', 'existing' => true] : null;
            case 'shell_post_sales_invoice':
            case 'shell_post_purchase_invoice':
                $table = $tool === 'shell_post_sales_invoice' ? 'erp_ar_postings' : 'erp_ap_postings';
                $st = pdo()->prepare("SELECT voucher_id FROM `$table` WHERE workspace_id=? AND company_id=? AND invoice_doc_id=?");
                $st->execute([$wid, $cid, $id]);
                $voucher = (int) $st->fetchColumn();

                return $voucher ? ['invoice_doc_id' => $id, 'voucher_id' => $voucher, 'status' => 'posted', 'existing' => true] : null;
            case 'shell_validate_purchase_invoice':
            case 'shell_approve_purchase_invoice':
                $target = $tool === 'shell_validate_purchase_invoice' ? 'validated' : 'approved';

                return ApPostingDomain::workflowStatus($wid, $cid, $id)['status'] === $target ? ['invoice_doc_id' => $id, 'status' => $target, 'existing' => true] : null;
            case 'shell_p2p_approve_order':
                return in_array($status, ['approved', 'final'], true) ? ['id' => $id, 'status' => $status, 'existing' => true] : null;
            case 'shell_p2p_approve_bill':
                return $status === 'matched' && (int) ($row['canonical_doc_id'] ?? 0) > 0
                    ? ['id' => (int) $row['canonical_doc_id'], 'bill_id' => $id, 'existing' => true] : null;
            case 'shell_p2p_reject_bill':
                return $status === 'rejected' ? ['id' => $id, 'status' => 'rejected', 'existing' => true] : null;
            case 'shell_p2p_amend_bill':
                return $status === 'pending' && (int) ($row['revision'] ?? 1) > (int) ($data['from_revision'] ?? 0)
                    ? ['id' => $id, 'revision' => (int) $row['revision'], 'status' => 'pending', 'existing' => true] : null;
            case 'shell_mf_approve_order':
                return in_array($status, ['approved', 'released', 'in_progress', 'qc', 'finished', 'closed'], true)
                    ? ['id' => $id, 'status' => $status, 'existing' => true] : null;
            case 'shell_mf_release_order':
                return in_array($status, ['released', 'in_progress', 'qc', 'finished', 'closed'], true)
                    ? ['id' => $id, 'status' => $status, 'existing' => true] : null;
            case 'shell_mf_issue_materials':
                if ($key === '') {
                    return null;
                }
                $st = pdo()->prepare('SELECT id FROM erp_mf_material_issues WHERE workspace_id=? AND company_id=? AND production_order_id=? AND idempotency_key=? LIMIT 1');
                $st->execute([$wid, $cid, $id, $key]);
                $issue = (int) $st->fetchColumn();

                return $issue ? ['id' => $id, 'status' => $status, 'issue_id' => $issue, 'existing' => true] : null;
            case 'shell_mf_receive_fg':
                if ($key === '') {
                    return null;
                }
                $st = pdo()->prepare('SELECT id, receipt_no, quantity, movement_id FROM erp_mf_fg_receipts WHERE workspace_id=? AND company_id=? AND production_order_id=? AND idempotency_key=? LIMIT 1');
                $st->execute([$wid, $cid, $id, $key]);
                $fg = $st->fetch(PDO::FETCH_ASSOC);

                return $fg ? ['ok' => true, 'fg_receipt_id' => (int) $fg['id'], 'receipt_no' => $fg['receipt_no'], 'quantity' => $fg['quantity'], 'movement_id' => (int) ($fg['movement_id'] ?? 0), 'existing' => true] : null;
            case 'shell_mf_close_order':
                return $status === 'closed' ? ['id' => $id, 'status' => 'closed', 'existing' => true] : null;
            case 'shell_mf_record_qc':
                return self::mfOpReplay($wid, $cid, 'mf_qc', $id, $key);
            case 'shell_mf_record_scrap':
                return self::mfOpReplay($wid, $cid, 'mf_scrap', $id, $key);
            case 'shell_mf_record_work_op':
                return self::mfOpReplay($wid, $cid, 'mf_work_op', $id, $key);
            case 'shell_approve_bom':
                return $status === 'approved' ? ['id' => $id, 'status' => 'approved', 'existing' => true] : null;
            case 'shell_post_voucher':
                return $status === 'final' ? ['id' => $id, 'status' => 'final', 'voucher_id' => $id, 'existing' => true] : null;
            case 'shell_close_fiscal_year':
                return $status === 'closed' ? ['id' => $id, 'status' => 'closed', 'existing' => true] : null;
            case 'shell_transition_check':
                $target = (string) ($data['target_status'] ?? '');

                return $target !== '' && $status === $target
                    ? ['id' => $id, 'status' => $target, 'existing' => true] : null;
            case 'shell_reverse_inventory_movement':
                $rev = self::stockMovementReversed($wid, $cid, $row);

                return $rev !== false ? ['movement_id' => $id, 'existing' => true] + $rev : null;
        }

        return null;
    }

    public static function eligible(string $tool, int $wid, int $cid, array $row): bool
    {
        try {
            self::assertEligible($tool, $wid, $cid, $row);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /** Creates the draft O2C billing invoice for the uninvoiced part of a delivery. No GL effect. */
    public static function draftInvoiceFromDelivery(int $wid, int $cid, int $uid, int $deliveryId): array
    {
        $delivery = self::record('acc_sales_deliveries', $wid, $cid, $deliveryId);
        $st = pdo()->prepare("SELECT dl.sales_line_id,dl.quantity,
            COALESCE((SELECT SUM(l.quantity) FROM erp_o2c_invoice_links l WHERE l.workspace_id=dl.workspace_id AND l.company_id=? AND l.delivery_id=dl.delivery_id AND l.sales_line_id=dl.sales_line_id AND COALESCE(l.status,'active')='active'),0) invoiced
            FROM acc_sales_delivery_lines dl WHERE dl.workspace_id=? AND dl.delivery_id=?");
        $st->execute([$cid, $wid, $deliveryId]);
        $lines = [];
        foreach ($st->fetchAll() as $l) {
            $open = OrderToCashDomain::scaledQty((string) $l['quantity']) - OrderToCashDomain::scaledQty((string) $l['invoiced']);
            if ($open > 0) {
                $lines[(int) $l['sales_line_id']] = ['quantity' => OrderToCashDomain::fixedQty($open)];
            }
        }
        if (!$lines) {
            throw new RuntimeException('این تحویل به‌طور کامل فاکتور شده است.');
        }
        $key = hash('sha256', 'shell-o2c-invoice:'.$wid.':'.$cid.':'.$deliveryId.':'.json_encode($lines));

        return OrderToCashDomain::createInvoiceFromDelivery($wid, $cid, $uid, (int) $delivery['sales_doc_id'], $deliveryId, $lines, $key);
    }

    private static function assertEligible(string $tool, int $wid, int $cid, array $row): void
    {
        $id = (int) $row['id'];
        $status = (string) ($row['workflow_status'] ?? $row['status'] ?? '');
        $type = (string) ($row['doc_type'] ?? '');
        $ok = match ($tool) {
            'shell_confirm_sales_order' => $status === 'draft' && in_array($type, ['preinvoice', 'invoice'], true) && !OrderToCashDomain::isBillingDocument($wid, $cid, $id),
            'shell_reserve_sales_stock', 'shell_deliver_sales_stock' => in_array($status, ['approved', 'final'], true) && in_array($type, ['preinvoice', 'invoice'], true) && !OrderToCashDomain::isBillingDocument($wid, $cid, $id),
            'shell_post_sales_invoice' => $type === 'invoice' && in_array($status, ['draft', 'approved'], true) && OrderToCashDomain::isBillingDocument($wid, $cid, $id),
            'shell_validate_purchase_invoice' => self::purchaseAt($wid, $cid, $row, 'draft'),
            'shell_approve_purchase_invoice' => self::purchaseAt($wid, $cid, $row, 'validated'),
            'shell_post_purchase_invoice' => self::purchaseAt($wid, $cid, $row, 'approved'),
            'shell_post_ar_receipt', 'shell_post_ap_payment' => $status === 'approved',
            'shell_reverse_ar_receipt' => $status === 'posted',
            'shell_allocate_ar_receipt' => $status === 'posted' && ArSettlementDomain::unallocatedReceiptAmount($wid, $cid, $id) > 0,
            'shell_allocate_ap_payment' => $status === 'posted' && ApSettlementDomain::unallocatedPaymentAmount($wid, $cid, $id) > 0,
            'shell_reverse_ap_invoice' => in_array($type, ['purchase_invoice_goods', 'purchase_invoice_service'], true) && ApPostingDomain::workflowStatus($wid, $cid, $id)['status'] === 'posted',
            'shell_inventory_receipt' => in_array($type, ['purchase_order_goods', 'purchase_invoice_goods'], true) && !in_array($status, ['void', 'cancelled'], true),
            'shell_create_check' => (int) $row['active'] === 1,
            'shell_transition_check' => TreasuryDomain::allowedTargetStatuses((string) ($row['direction'] ?? ''), (string) ($row['status'] ?? 'open')) !== [],
            'shell_reverse_inventory_movement' => self::stockMovementReversible($wid, $cid, $row),
            'shell_p2p_approve_order' => $type === 'purchase_order_goods' && $status === 'draft',
            'shell_p2p_submit_bill' => $type === 'purchase_order_goods' && in_array($status, ['approved', 'final'], true) && self::p2pInvoiceable($wid, $cid, $id),
            'shell_p2p_approve_bill' => $status === 'pending',
            'shell_p2p_reject_bill' => $status === 'pending',
            'shell_p2p_amend_bill' => $status === 'rejected',
            'shell_mf_approve_order' => $status === 'draft',
            'shell_mf_release_order' => $status === 'approved',
            'shell_mf_issue_materials' => in_array($status, ['released', 'in_progress', 'qc'], true) && self::mfIssueRemaining($wid, $cid, $id) !== [],
            'shell_mf_record_qc' => in_array($status, ['released', 'in_progress', 'qc'], true),
            'shell_mf_record_scrap' => !in_array($status, ['draft', 'approved', 'closed'], true),
            'shell_mf_receive_fg' => in_array($status, ['qc', 'in_progress', 'finished'], true) && (float) ($row['accepted_qc_qty'] ?? 0) > (float) ($row['received_fg_qty'] ?? 0),
            'shell_mf_close_order' => in_array($status, ['finished', 'qc'], true),
            'shell_mf_record_work_op' => !in_array($status, ['draft', 'approved', 'closed'], true),
            'shell_approve_bom' => $status === 'draft',
            'shell_post_voucher' => $status === 'draft',
            'shell_close_fiscal_year' => $status === 'open',
        };
        if (!$ok) {
            throw new RuntimeException('وضعیت یا نوع این رکورد برای «'.self::OPERATIONS[$tool][1].'» مجاز نیست.');
        }
    }

    private static function purchaseAt(int $wid, int $cid, array $row, string $stage): bool
    {
        return in_array((string) $row['doc_type'], ['purchase_invoice_goods', 'purchase_invoice_service'], true)
            && !in_array((string) $row['workflow_status'], ['void', 'cancelled', 'final'], true)
            && ApPostingDomain::workflowStatus($wid, $cid, (int) $row['id'])['status'] === $stage;
    }

    private static function data(string $tool, int $wid, int $cid, array $row, array $in): array
    {
        $S = ShellFormSupport::class;
        $id = (int) $row['id'];
        $warehouse = static fn () => $S::ref('acc_warehouses', (int) ($in['warehouse_id'] ?? 0) ?: ($row['warehouse_id'] ?? 0), $wid, $cid, true, 'انبار');
        $notes = static fn (int $max = 500) => $S::text($in['notes'] ?? '', $max);

        switch ($tool) {
            case 'shell_inventory_receipt':
                $lines = [];
                if (! empty($in['lines']) && is_array($in['lines'])) {
                    foreach ($in['lines'] as $raw) {
                        if (! is_array($raw)) {
                            continue;
                        }
                        $lineId = (int) ($raw['purchase_line_id'] ?? 0);
                        if ($lineId < 1) {
                            throw new RuntimeException('ردیف خرید برای این سند معتبر نیست.');
                        }
                        $accepted = number_format(max(0, (float) ($raw['accepted_qty'] ?? 0)), 4, '.', '');
                        $rejected = number_format(max(0, (float) ($raw['rejected_qty'] ?? 0)), 4, '.', '');
                        if ((float) $accepted + (float) $rejected <= 0) {
                            continue;
                        }
                        $lines[] = ['purchase_line_id' => $lineId, 'accepted_qty' => $accepted, 'rejected_qty' => $rejected];
                    }
                } else {
                    foreach (InventoryDomain::purchasePipeline($wid, $cid, ['purchase_doc_id' => $id, 'limit' => 300])['rows'] as $l) {
                        $lines[] = ['purchase_line_id' => (int) $l['purchase_line_id'], 'accepted_qty' => number_format((float) $l['expected_inbound'], 4, '.', ''), 'rejected_qty' => '0'];
                    }
                }
                if (!$lines) {
                    throw new RuntimeException('ردیف دریافت‌نشده‌ای برای این سند خرید وجود ندارد.');
                }
                $data = ['warehouse_id' => $warehouse(), 'receipt_date' => $S::date(($in['receipt_date'] ?? '') ?: date('Y-m-d'), true, 'تاریخ رسید'), 'lines' => $lines, 'notes' => $notes(1000)];
                InventoryDomain::validateReceiptArgs($wid, $cid, ['purchase_doc_id' => $id] + $data);

                return $data;
            case 'shell_p2p_submit_bill':
                $invoiceNo = $S::text($in['invoice_no'] ?? '', 120, true, 'شماره فاکتور تأمین‌کننده');
                $invoiceDate = $S::date(($in['invoice_date'] ?? '') ?: date('Y-m-d'), true, 'تاریخ فاکتور');
                $lines = [];
                if (! empty($in['lines']) && is_array($in['lines'])) {
                    foreach ($in['lines'] as $lineId => $spec) {
                        if (! is_array($spec)) {
                            continue;
                        }
                        $lid = is_int($lineId) ? $lineId : (int) $lineId;
                        if ($lid < 1) {
                            throw new RuntimeException('ردیف سفارش برای صورتحساب معتبر نیست.');
                        }
                        $lines[$lid] = [
                            'quantity' => (string) $spec['quantity'],
                            'unit_price' => (string) $spec['unit_price'],
                        ];
                    }
                } else {
                    foreach (PurchaseMatchingDomain::preview($wid, $cid, $id)['lines'] as $line) {
                        if ((float) $line['invoiceable_qty'] > 0) {
                            $lines[(int) $line['id']] = ['quantity' => (string) $line['invoiceable_qty'], 'unit_price' => (string) $line['unit_price']];
                        }
                    }
                }
                if (!$lines) {
                    throw new RuntimeException('مقدار دریافت‌شده صورتحساب‌نشده‌ای برای این سفارش وجود ندارد.');
                }

                return ['invoice_no' => $invoiceNo, 'invoice_date' => $invoiceDate, 'lines' => $lines];
            case 'shell_reserve_sales_stock':
            case 'shell_deliver_sales_stock':
                $wh = $warehouse();
                $deliver = $tool === 'shell_deliver_sales_stock';
                $lines = [];
                foreach (SalesDomain::fulfillment($wid, $cid, ['sales_doc_id' => $id, 'warehouse_id' => $wh])['rows'] as $l) {
                    $qty = (float) ($deliver ? $l['reserved_qty'] : $l['outstanding_qty']);
                    if ($qty > 0) {
                        $lines[] = ['sales_line_id' => (int) $l['sales_line_id'], 'quantity' => number_format($qty, 4, '.', '')];
                    }
                }
                if (!$lines) {
                    throw new RuntimeException($deliver ? 'موجودی رزروشده‌ای برای تحویل وجود ندارد.' : 'مقدار باقیمانده‌ای برای رزرو وجود ندارد.');
                }
                $data = ['warehouse_id' => $wh, 'lines' => $lines, 'notes' => $notes()];
                if ($deliver) {
                    $data['delivery_date'] = $S::date(($in['delivery_date'] ?? '') ?: date('Y-m-d'), true, 'تاریخ تحویل');
                    SalesDomain::normalizeDeliveryArgs($wid, $cid, ['sales_doc_id' => $id] + $data);
                } else {
                    SalesDomain::normalizeReservationArgs($wid, $cid, ['sales_doc_id' => $id] + $data);
                }

                return $data;
            case 'shell_p2p_reject_bill':
                return ['reason' => $S::text($in['reason'] ?? '', 1000, true, 'دلیل رد')];
            case 'shell_p2p_amend_bill':
                $invoiceDate = $S::date(($in['invoice_date'] ?? '') ?: (string) ($row['invoice_date'] ?? date('Y-m-d')), true, 'تاریخ فاکتور');
                $amendNote = $S::text($in['amend_note'] ?? '', 1000, true, 'شرح اصلاح');
                $lines = [];
                foreach (PurchaseMatchingDomain::preview($wid, $cid, (int) $row['purchase_order_id'])['lines'] as $line) {
                    if ((float) $line['invoiceable_qty'] > 0) {
                        $lines[(int) $line['id']] = ['quantity' => (string) $line['invoiceable_qty'], 'unit_price' => (string) $line['unit_price']];
                    }
                }
                if (!$lines) {
                    throw new RuntimeException('مقدار دریافت‌شده صورتحساب‌نشده‌ای برای اصلاح این صورتحساب وجود ندارد.');
                }

                return ['invoice_date' => $invoiceDate, 'amend_note' => $amendNote, 'lines' => $lines, 'from_revision' => (int) ($row['revision'] ?? 1)];
            case 'shell_mf_issue_materials':
                $lines = self::mfIssueRemaining($wid, $cid, $id);
                if (!$lines) {
                    throw new RuntimeException('مقدار باقیمانده‌ای برای صدور مواد وجود ندارد.');
                }

                return ['lines' => $lines];
            case 'shell_mf_record_qc':
                $decision = $S::choice($in['decision'] ?? '', ['accept', 'reject'], 'accept', 'تصمیم کیفیت');
                $quantity = number_format($S::number($in['quantity'] ?? 0, 0.0001, null, 'مقدار'), 4, '.', '');
                $reason = $S::text($in['reason'] ?? '', 500, $decision === 'reject', 'دلیل رد');

                return ['decision' => $decision, 'quantity' => $quantity, 'reason' => $reason];
            case 'shell_mf_record_scrap':
                $quantity = number_format($S::number($in['quantity'] ?? 0, 0.0001, null, 'مقدار'), 4, '.', '');
                $reason = $S::text($in['reason'] ?? '', 500, true, 'دلیل ضایعات');
                $component = $S::ref('acc_items', $in['component_item_id'] ?? 0, $wid, $cid, false, 'جزء');

                return ['quantity' => $quantity, 'reason' => $reason, 'component_item_id' => $component];
            case 'shell_mf_receive_fg':
                $open = max(0, (float) ($row['accepted_qc_qty'] ?? 0) - (float) ($row['received_fg_qty'] ?? 0));
                $quantity = number_format($S::number(($in['quantity'] ?? '') !== '' ? $in['quantity'] : $open, 0.0001, $open, 'مقدار'), 4, '.', '');

                return ['quantity' => $quantity];
            case 'shell_mf_record_work_op':
                $minutes = number_format($S::number($in['minutes'] ?? 0, 0, null, 'دقیقه'), 2, '.', '');
                $outputQty = number_format($S::number($in['output_qty'] ?? 0, 0, null, 'مقدار خروجی'), 4, '.', '');
                if ((float) $minutes <= 0 && (float) $outputQty <= 0) {
                    throw new RuntimeException('دقیقه یا مقدار خروجی عملیات کارگاهی الزامی است.');
                }
                $opType = $S::text($in['op_type'] ?? 'work', 40) ?: 'work';

                return ['op_type' => $opType, 'minutes' => $minutes, 'output_qty' => $outputQty, 'notes' => $notes()];
            case 'shell_reverse_ar_receipt':
            case 'shell_reverse_ap_invoice':
                return ['reversal_date' => $S::date(($in['reversal_date'] ?? '') ?: date('Y-m-d'), true, 'تاریخ برگشت')];
            case 'shell_allocate_ar_receipt':
            case 'shell_allocate_ap_payment':
                return self::allocateData($tool, $wid, $cid, $row, $in);
            case 'shell_transition_check':
                $direction = (string) ($row['direction'] ?? '');
                $allowed = TreasuryDomain::allowedTargetStatuses($direction, (string) ($row['status'] ?? 'open'));
                if (!$allowed) {
                    throw new RuntimeException('این چک برای تغییر وضعیت آماده نیست.');
                }
                $options = array_intersect_key(TreasuryDomain::CHECK_STATUS_LABELS, array_flip($allowed));
                $target = $S::choice($in['target_status'] ?? '', array_keys($options), '', 'وضعیت هدف');

                return [
                    'target_status' => $target,
                    'notes' => $notes() ?: 'تغییر وضعیت پس از تأیید و اجرای پیشنهاد',
                ];
            case 'shell_reverse_inventory_movement':
                return ['notes' => $notes(1000)];
            case 'shell_create_check':
                $data = [
                    'direction' => $S::choice($in['direction'] ?? '', ['receivable', 'payable'], 'receivable', 'نوع چک'),
                    'check_no' => $S::text($in['check_no'] ?? '', 100, true, 'شماره چک'),
                    'amount' => number_format($S::number($in['amount'] ?? 0, 0.01, null, 'مبلغ'), 2, '.', ''),
                    'due_date' => $S::date($in['due_date'] ?? '', true, 'سررسید'),
                    'party_id' => $S::ref('acc_parties', $in['party_id'] ?? 0, $wid, $cid, false, 'طرف حساب'),
                    'notes' => $notes() ?: 'ثبت‌شده پس از تأیید و اجرای پیشنهاد',
                ];
                $st = pdo()->prepare('SELECT 1 FROM acc_checks WHERE workspace_id=? AND company_id=? AND direction=? AND check_no=? LIMIT 1');
                $st->execute([$wid, $cid, $data['direction'], $data['check_no']]);
                if ($st->fetchColumn()) {
                    throw new RuntimeException('چکی با این شماره و نوع قبلاً ثبت شده است.');
                }

                return $data;
        }

        return [];
    }

    /** Stored once per proposal so execute retries reuse the same allocation key. */
    public static function effectKey(int $wid, int $cid, int $proposalId, string $tool, int $id): string
    {
        return hash('sha256', 'shell-post:'.$wid.':'.$cid.':'.$proposalId.':'.$tool.':'.$id);
    }

    /** @return array{invoice_doc_id:int,amount:string} */
    private static function allocateData(string $tool, int $wid, int $cid, array $row, array $in): array
    {
        $S = ShellFormSupport::class;
        $ar = $tool === 'shell_allocate_ar_receipt';
        $invoiceTable = $ar ? 'acc_sales_docs' : 'acc_purchase_docs';
        $invoiceLabel = $ar ? 'فاکتور فروش' : 'فاکتور خرید';
        $invoiceId = (int) $S::ref($invoiceTable, $in['invoice_doc_id'] ?? 0, $wid, $cid, true, $invoiceLabel);
        $amount = number_format($S::number($in['amount'] ?? 0, 0.01, null, 'مبلغ تخصیص'), 2, '.', '');
        $scaled = PurchaseMatchingDomain::scaled($amount, 2, 10000000000);
        $id = (int) $row['id'];
        if ((string) ($row['status'] ?? '') !== 'posted') {
            throw new RuntimeException($ar ? 'فقط رسید ثبت‌شده قابل تخصیص است.' : 'فقط پرداخت ثبت‌شده قابل تخصیص است.');
        }
        $unalloc = $ar
            ? ArSettlementDomain::unallocatedReceiptAmount($wid, $cid, $id)
            : ApSettlementDomain::unallocatedPaymentAmount($wid, $cid, $id);
        if ($scaled > $unalloc) {
            throw new RuntimeException($ar ? 'مبلغ تخصیص از مانده رسید بیشتر است.' : 'مبلغ تخصیص از مانده پرداخت بیشتر است.');
        }
        if ($ar) {
            $st = pdo()->prepare('SELECT d.party_id, d.doc_type FROM erp_ar_postings p JOIN acc_sales_docs d ON d.id=p.invoice_doc_id AND d.workspace_id=p.workspace_id WHERE p.workspace_id=? AND p.company_id=? AND p.invoice_doc_id=? LIMIT 1');
            $st->execute([$wid, $cid, $invoiceId]);
            $inv = $st->fetch(PDO::FETCH_ASSOC);
            if (!$inv || (string) ($inv['doc_type'] ?? '') !== 'invoice') {
                throw new RuntimeException('فاکتور AR ثبت‌شده پیدا نشد.');
            }
            if ((int) $inv['party_id'] !== (int) $row['party_id']) {
                throw new RuntimeException('مشتری رسید و فاکتور یکسان نیست.');
            }
            if ($scaled > ArSettlementDomain::invoiceOpenAmount($wid, $cid, $invoiceId)) {
                throw new RuntimeException('مبلغ تخصیص از مانده فاکتور بیشتر است.');
            }
        } else {
            $st = pdo()->prepare('SELECT d.party_id, d.doc_type, p.reversal_voucher_id FROM erp_ap_postings p JOIN acc_purchase_docs d ON d.id=p.invoice_doc_id AND d.workspace_id=p.workspace_id WHERE p.workspace_id=? AND p.company_id=? AND p.invoice_doc_id=? LIMIT 1');
            $st->execute([$wid, $cid, $invoiceId]);
            $inv = $st->fetch(PDO::FETCH_ASSOC);
            if (!$inv || !in_array((string) ($inv['doc_type'] ?? ''), ['purchase_invoice_goods', 'purchase_invoice_service'], true)) {
                throw new RuntimeException('فاکتور AP ثبت‌شده پیدا نشد.');
            }
            if (!empty($inv['reversal_voucher_id'])) {
                throw new RuntimeException('فاکتور معکوس‌شده قابل تخصیص نیست.');
            }
            if ((int) $inv['party_id'] !== (int) $row['party_id']) {
                throw new RuntimeException('تأمین‌کننده پرداخت و فاکتور یکسان نیست.');
            }
            $open = PurchaseMatchingDomain::scaled((string) (ApPostingDomain::invoiceOutstanding($wid, $cid, $invoiceId)['outstanding'] ?? '0'), 2, 10000000000);
            if ($scaled > $open) {
                throw new RuntimeException('مبلغ تخصیص از مانده فاکتور بیشتر است.');
            }
        }

        return ['invoice_doc_id' => $invoiceId, 'amount' => $amount];
    }

    /** @return array<string, mixed>|null */
    private static function allocationReplay(int $wid, int $cid, string $table, string $key): ?array
    {
        if ($key === '' || !in_array($table, ['erp_ar_allocations', 'erp_ap_allocations'], true)) {
            return null;
        }
        $st = pdo()->prepare("SELECT id, status FROM `$table` WHERE workspace_id=? AND company_id=? AND idempotency_key=? LIMIT 1");
        $st->execute([$wid, $cid, $key]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        return $row ? ['id' => (int) $row['id'], 'status' => (string) $row['status'], 'existing' => true] : null;
    }

    /**
     * Settlement display for shell surfaces. Posted cash is not PAID until allocated.
     *
     * @return array{unallocated:?string,settlement_label:string}
     */
    public static function cashSettlementView(string $kind, int $wid, int $cid, int $id, string $status, string $amount): array
    {
        $labels = [
            'draft' => 'پیش‌نویس',
            'approved' => 'تأییدشده',
            'posted' => 'ثبت‌شده',
            'reversed' => 'برگشت‌شده',
        ];
        $base = $labels[$status] ?? $status;
        if ($status !== 'posted' || $wid < 1 || $cid < 1 || $id < 1) {
            return ['unallocated' => null, 'settlement_label' => $base];
        }
        try {
            $left = $kind === 'ar'
                ? ArSettlementDomain::unallocatedReceiptAmount($wid, $cid, $id)
                : ApSettlementDomain::unallocatedPaymentAmount($wid, $cid, $id);
        } catch (Throwable) {
            return ['unallocated' => null, 'settlement_label' => $base];
        }
        $fixed = PurchaseMatchingDomain::fixed(max(0, $left), 2);
        $total = PurchaseMatchingDomain::scaled($amount !== '' ? $amount : '0', 2, 10000000000);
        if ($left <= 0) {
            $claim = 'ثبت‌شده — تخصیص‌شده';
        } elseif ($left < $total) {
            $claim = 'ثبت‌شده — تخصیص جزئی';
        } else {
            $claim = 'ثبت‌شده — تخصیص‌نیافته';
        }

        return ['unallocated' => $fixed, 'settlement_label' => $claim];
    }

    /**
     * @return array{open_amount:?string,settlement_label:string}
     */
    public static function invoiceSettlementView(string $kind, int $wid, int $cid, int $invoiceDocId): array
    {
        try {
            if ($kind === 'ar') {
                $st = ArSettlementDomain::invoiceSettlementStatus($wid, $cid, $invoiceDocId);
                $map = ['OPEN' => 'باز', 'PARTIALLY_SETTLED' => 'تسویه جزئی', 'SETTLED' => 'تسویه‌شده'];

                return ['open_amount' => (string) $st['open_amount'], 'settlement_label' => $map[$st['status']] ?? (string) $st['status']];
            }
            $st = ApPostingDomain::invoiceOutstanding($wid, $cid, $invoiceDocId);
            $map = ['NOT_POSTED' => 'ثبت‌نشده', 'OPEN' => 'باز', 'SETTLED' => 'تسویه‌شده', 'REVERSED' => 'برگشت‌شده', 'OVER_ALLOCATED' => 'تخصیص بیش از مانده'];
            $status = (string) ($st['status'] ?? '');

            return ['open_amount' => $st['outstanding'] !== null ? (string) $st['outstanding'] : null, 'settlement_label' => $map[$status] ?? $status];
        } catch (Throwable) {
            return ['open_amount' => null, 'settlement_label' => '—'];
        }
    }

    /** @return array<string, mixed>|null */
    private static function mfOpReplay(int $wid, int $cid, string $sourceType, int $orderId, string $key): ?array
    {
        if ($key === '') {
            return null;
        }
        $st = pdo()->prepare('SELECT result_json FROM erp_mf_idempotency WHERE workspace_id=? AND company_id=? AND source_type=? AND source_id=? AND idempotency_key=? LIMIT 1');
        $st->execute([$wid, $cid, $sourceType, $orderId, $key]);
        $decoded = json_decode((string) $st->fetchColumn(), true);

        return is_array($decoded) ? $decoded + ['existing' => true] : null;
    }

    /** @return list<array{snapshot_line_id:int,quantity:string}> */
    private static function mfIssueRemaining(int $wid, int $cid, int $orderId): array
    {
        $st = pdo()->prepare('SELECT id, required_qty, issued_qty FROM erp_mf_order_bom_snapshot WHERE workspace_id=? AND company_id=? AND production_order_id=? ORDER BY line_no');
        $st->execute([$wid, $cid, $orderId]);
        $lines = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $line) {
            $open = (float) $line['required_qty'] - (float) $line['issued_qty'];
            if ($open > 0.00005) {
                $lines[] = ['snapshot_line_id' => (int) $line['id'], 'quantity' => number_format($open, 4, '.', '')];
            }
        }

        return $lines;
    }

    private static function record(string $table, int $wid, int $cid, int $id, bool $lock = false): array
    {
        $st = pdo()->prepare("SELECT * FROM `$table` WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1".($lock ? ' FOR UPDATE' : ''));
        $st->execute([$id, $wid, $cid]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new RuntimeException('record_not_in_scope');
        }

        return $row;
    }

    /** Content fingerprint. Workflow status columns are excluded and checked by assertEligible. */
    private static function fingerprint(string $table, int $wid, array $row): string
    {
        $columns = match ($table) {
            'acc_sales_docs', 'acc_purchase_docs' => ['doc_type', 'document_no', 'party_invoice_no', 'document_date', 'party_id', 'warehouse_id', 'total_before_discount', 'discount_total', 'tax_total', 'net_total', 'created_by'],
            'erp_ar_receipts' => ['receipt_no', 'receipt_date', 'party_id', 'cash_account_id', 'amount', 'payment_method', 'created_by'],
            'erp_ap_payments' => ['payment_no', 'payment_date', 'party_id', 'cash_account_id', 'amount', 'payment_method', 'created_by'],
            'erp_p2p_vendor_bills' => ['purchase_order_id', 'supplier_id', 'supplier_invoice_no', 'invoice_date', 'payload_hash', 'total_amount', 'submitted_by', 'revision'],
            'erp_mf_production_orders' => ['order_no', 'bom_id', 'planned_qty', 'raw_warehouse_id', 'fg_warehouse_id', 'output_item_id', 'received_fg_qty', 'accepted_qc_qty', 'rejected_qc_qty', 'scrap_qty', 'created_by'],
            'erp_production_boms' => ['code', 'revision', 'output_item_id', 'output_qty', 'notes', 'created_by'],
            'acc_vouchers' => ['voucher_no', 'voucher_date', 'voucher_type', 'description', 'total_debit', 'total_credit', 'created_by'],
            'acc_fiscal_years' => ['title', 'start_date', 'end_date'],
            'acc_checks' => ['direction', 'check_no', 'amount', 'due_date', 'party_id', 'cash_account_id', 'status', 'notes'],
            'acc_stock_movements' => ['movement_date', 'movement_type', 'direction', 'warehouse_id', 'item_id', 'quantity', 'unit_cost', 'source_type', 'source_id', 'source_line_id', 'reference_no', 'status'],
            default => ['id', 'name'],
        };
        $payload = [];
        foreach ($columns as $c) {
            $payload[$c] = (string) ($row[$c] ?? '');
        }
        $lines = ['acc_sales_docs' => ['acc_sales_lines', 'sales_doc_id'], 'acc_purchase_docs' => ['acc_purchase_lines', 'purchase_doc_id'], 'erp_production_boms' => ['erp_production_bom_lines', 'bom_id'], 'acc_vouchers' => ['acc_voucher_lines', 'voucher_id']][$table] ?? null;
        if ($lines) {
            $st = pdo()->prepare("SELECT * FROM `{$lines[0]}` WHERE workspace_id=? AND `{$lines[1]}`=? ORDER BY id");
            $st->execute([$wid, (int) $row['id']]);
            $payload['lines'] = array_map(static fn ($l) => array_map(static fn ($v) => (string) $v, $l), $st->fetchAll(PDO::FETCH_ASSOC));
        }

        return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    private static function canonical(array $data): string
    {
        $sort = static function (array $a) use (&$sort): array {
            ksort($a);
            foreach ($a as $k => $v) {
                if (is_array($v)) {
                    $a[$k] = $sort($v);
                }
            }

            return $a;
        };

        return json_encode($sort($data), JSON_UNESCAPED_UNICODE);
    }

    private static function assertModule(string $module, int $wid): void
    {
        foreach ([$module, 'ai'] as $m) {
            if (!ModuleRegistry::enabled($m, $wid)) {
                throw new RuntimeException('ماژول «'.(ModuleRegistry::definitions()[$m]['title'] ?? $m).'» در این فضای کاری غیرفعال است.');
            }
        }
    }

    public static function lock(PDO $db, string $name): void
    {
        $st = $db->prepare('SELECT GET_LOCK(?, 15)');
        $st->execute([$name]);
        if ((int) $st->fetchColumn() !== 1) {
            throw new RuntimeException('write_in_progress');
        }
    }

    public static function unlock(PDO $db, string $name): void
    {
        $db->prepare('SELECT RELEASE_LOCK(?)')->execute([$name]);
    }

    private static function stockMovementReversible(int $wid, int $cid, array $row): bool
    {
        if ((string) ($row['status'] ?? '') !== 'posted') {
            return false;
        }
        if ((string) ($row['source_type'] ?? '') !== WarehouseStockApi::EVENT_SOURCE_TYPE) {
            return false;
        }
        $eventId = (int) ($row['source_id'] ?? 0);
        if ($eventId < 1) {
            return false;
        }
        $st = pdo()->prepare("SELECT status,event_type FROM erp_wms_stock_events WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1");
        $st->execute([$eventId, $wid, $cid]);
        $event = $st->fetch(PDO::FETCH_ASSOC);
        if (!$event || (string) ($event['status'] ?? '') !== 'posted') {
            return false;
        }

        return (string) ($event['event_type'] ?? '') !== 'movement_reversal';
    }

    /** @return array<string, mixed>|false */
    private static function stockMovementReversed(int $wid, int $cid, array $row)
    {
        if ((string) ($row['source_type'] ?? '') !== WarehouseStockApi::EVENT_SOURCE_TYPE) {
            return false;
        }
        $eventId = (int) ($row['source_id'] ?? 0);
        if ($eventId < 1) {
            return false;
        }
        $st = pdo()->prepare('SELECT status,reversed_by_event_id FROM erp_wms_stock_events WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1');
        $st->execute([$eventId, $wid, $cid]);
        $event = $st->fetch(PDO::FETCH_ASSOC);
        if (!$event || (string) ($event['status'] ?? '') !== 'reversed') {
            return false;
        }

        $revEventId = (int) ($event['reversed_by_event_id'] ?? 0);
        $movementId = self::reverseInventoryResultMovementId($wid, $cid, $row, [
            'id' => $revEventId,
            'movement_ids' => [],
        ]);

        return [
            'reversal_of_event_id' => $eventId,
            'id' => $revEventId,
            'status' => 'reversed',
            'movement_ids' => $movementId > 0 ? [$movementId] : [],
        ];
    }

    /** Link execute results to a posted acc_stock_movements row from the reversal event, not the WMS event id. */
    private static function reverseInventoryResultMovementId(int $wid, int $cid, array $originalRow, array $out): int
    {
        $ids = $out['movement_ids'] ?? null;
        if (is_array($ids)) {
            foreach ($ids as $mid) {
                if ((int) $mid > 0) {
                    return (int) $mid;
                }
            }
        }
        $revEventId = (int) ($out['id'] ?? 0);
        if ($revEventId < 1) {
            return 0;
        }
        $origDir = (string) ($originalRow['direction'] ?? '');
        $revDir = $origDir === 'in' ? 'out' : ($origDir === 'out' ? 'in' : '');
        $itemId = (int) ($originalRow['item_id'] ?? 0);
        $lineNo = (int) ($originalRow['source_line_id'] ?? 0);
        $sql = "SELECT id FROM acc_stock_movements WHERE workspace_id=? AND company_id=? AND source_type=? AND source_id=? AND status='posted'";
        $params = [$wid, $cid, WarehouseStockApi::EVENT_SOURCE_TYPE, $revEventId];
        if ($revDir !== '') {
            $sql .= ' AND direction=?';
            $params[] = $revDir;
        }
        if ($itemId > 0) {
            $sql .= ' AND item_id=?';
            $params[] = $itemId;
        }
        if ($lineNo > 0) {
            $sql .= ' AND source_line_id=?';
            $params[] = $lineNo;
        }
        $sql .= ' ORDER BY id LIMIT 1';
        $st = pdo()->prepare($sql);
        $st->execute($params);

        return (int) $st->fetchColumn();
    }
}
