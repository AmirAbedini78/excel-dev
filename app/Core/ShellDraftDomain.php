<?php
/**
 * Permission-checked entry points for shell forms that create drafts or non-posting records.
 * Delegates every write to the owning domain service. Posting stays behind proposal approve -> execute.
 */
final class ShellDraftDomain
{
    public const PERMISSIONS = [
        'sales' => 'accounting.sales.manage',
        'purchase' => 'accounting.purchase.manage',
        'voucher' => 'accounting.vouchers.manage',
        'ar_receipt' => 'accounting.treasury.manage',
        'ap_payment' => 'accounting.treasury.manage',
        'bom' => 'production.manage',
        'plan' => 'production.manage',
        'mf_order' => 'production.manage',
        'industrial_bom' => 'accounting.production.manage',
        'industrial_order' => 'accounting.production.manage',
        'trade_case' => 'trade.manage',
        'trade_shipment' => 'trade.manage',
        'trade_cost' => 'trade.manage',
        'trade_milestone' => 'trade.manage',
        'workflow' => 'workflow.manage',
        'crm_opportunity' => 'crm.manage',
        'crm_activity' => 'crm.manage',
        'crm_contact' => 'crm.manage',
        'master_proposal' => 'accounting.master.manage',
    ];

    public static function create(string $kind, int $wid, int $cid, int $uid, array $input, string $key): int
    {
        $permission = self::PERMISSIONS[$kind] ?? throw new RuntimeException('shell_draft_not_allowed');
        ShellFormSupport::assertScope($wid, $cid, $uid, $permission);
        if ($kind === 'master_proposal' && !Tenant::can('ai.use')) {
            throw new RuntimeException('permission_denied');
        }
        $args = self::args($kind, $wid, $cid, $input);

        return ShellFormSupport::once($wid, $cid, $uid, 'draft.'.$kind, $key, $args, function () use ($kind, $wid, $cid, $uid, $args, $key) {
            $hex = hash('sha256', "$wid:$cid:$uid:$kind:$key");
            $out = match ($kind) {
                'sales' => AiToolRegistry::createShellDraft('create_sales_invoice_draft', $wid, $cid, $uid, $args),
                'purchase' => AiToolRegistry::createShellDraft('create_purchase_invoice_draft', $wid, $cid, $uid, $args),
                'voucher' => VoucherDomain::save($wid, $cid, $uid, $args + ['status' => 'draft']),
                'ar_receipt' => ArSettlementDomain::createDraftReceipt($wid, $cid, $uid, $args + ['idempotency_key' => $hex]),
                'ap_payment' => ApSettlementDomain::createDraftPayment($wid, $cid, $uid, $args + ['idempotency_key' => $hex]),
                'bom' => ProductionDomain::createBom($wid, $cid, $uid, $args),
                'plan' => ProductionDomain::createPlan($wid, $cid, $uid, $args),
                'mf_order' => ManufacturingExecutionDomain::createOrder($wid, $cid, $uid, $args),
                'industrial_bom' => IndustrialAccountingDomain::saveBom($wid, $cid, $uid, $args),
                'industrial_order' => IndustrialAccountingDomain::saveProductionOrder($wid, $cid, $uid, $args),
                'trade_case' => TradeDomain::createCase($wid, $cid, $uid, $args),
                'trade_shipment' => TradeDomain::createShipment($wid, $cid, $uid, $args),
                'trade_cost' => TradeDomain::addCost($wid, $cid, $uid, $args),
                'trade_milestone' => TradeDomain::addMilestone($wid, $cid, $uid, $args),
                'workflow' => WorkflowDomain::createDefinition($wid, $cid, $uid, $args),
                'crm_opportunity' => CrmDomain::createOpportunity($wid, $cid, $uid, $args),
                'crm_activity' => CrmDomain::createActivity($wid, $cid, $uid, $args),
                'crm_contact' => CrmDomain::createContact($wid, $cid, $uid, $args),
                'master_proposal' => AiToolRegistry::storeProposal($wid, $cid, 0, 'propose_master_data_operation', $args, '', 'shell-'.$hex),
            };

            return is_array($out) ? (int) $out['id'] : (int) $out;
        });
    }

    private static function args(string $kind, int $wid, int $cid, array $in): array
    {
        $S = ShellFormSupport::class;
        $party = static fn (bool $req = true) => $S::ref('acc_parties', $in['party_id'] ?? 0, $wid, $cid, $req, 'طرف حساب');
        $notes = static fn (string $k = 'notes', int $max = 2000) => $S::text($in[$k] ?? '', $max);

        switch ($kind) {
            case 'sales':
            case 'purchase':
                $taxpayer = ['not_sent', 'waiting', 'approved', 'rejected', 'canceled'];
                $args = [
                    'party_id' => $party(),
                    'document_date' => $S::date($in['document_date'] ?? '', true, 'تاریخ سند'),
                    'warehouse_id' => $S::ref('acc_warehouses', $in['warehouse_id'] ?? 0, $wid, $cid, false, 'انبار'),
                    'cost_center_id' => $S::ref('acc_cost_centers', $in['cost_center_id'] ?? 0, $wid, $cid, false, 'مرکز هزینه'),
                    'project_id' => $S::ref('acc_projects', $in['project_id'] ?? 0, $wid, $cid, false, 'پروژه'),
                    'taxpayer_status' => $S::choice($in['taxpayer_status'] ?? '', $taxpayer, 'not_sent', 'وضعیت مودیان'),
                    'notes' => $notes(),
                    'lines' => self::lines($in['lines'] ?? [], static function (array $l) use ($S, $wid, $cid, $kind) {
                        $line = [
                            'item_id' => $S::ref('acc_items', $l['item_id'] ?? 0, $wid, $cid, true, 'کالا'),
                            'quantity' => $S::number($l['quantity'] ?? 0, 0.0001, null, 'مقدار'),
                            'unit_price' => $S::number($l['unit_price'] ?? 0, 0, null, 'قیمت واحد'),
                            'discount_amount' => $S::number($l['discount_amount'] ?? 0, 0, null, 'تخفیف'),
                            'description' => $S::text($l['description'] ?? '', 255),
                        ];
                        if ($kind === 'sales') {
                            $line['tax_percent'] = $S::number($l['tax_percent'] ?? 0, 0, 100, 'درصد مالیات');
                        }

                        return $line;
                    }),
                ];
                if ($kind === 'sales') {
                    $args['doc_type'] = $S::choice($in['doc_type'] ?? '', ['preinvoice', 'invoice', 'return'], 'invoice', 'نوع سند');
                    $args['due_date'] = $S::date($in['due_date'] ?? '', false, 'سررسید');
                } else {
                    $args['doc_type'] = $S::choice($in['doc_type'] ?? '', PurchaseDocumentDomain::TYPES, 'purchase_invoice_goods', 'نوع سند');
                    if (str_contains((string) $args['doc_type'], 'service')) {
                        $args['warehouse_id'] = null;
                    }
                }

                return $args;
            case 'voucher':
                $voucherNo = $S::text($in['voucher_no'] ?? '', 100);
                if ($voucherNo === '') {
                    $voucherNo = VoucherDomain::nextNumber($wid, $cid);
                }

                return [
                    'voucher_no' => $voucherNo,
                    'voucher_date' => $S::date($in['voucher_date'] ?? '', true, 'تاریخ سند'),
                    'voucher_type' => $S::choice($in['voucher_type'] ?? '', ['general', 'opening', 'closing', 'adjustment'], 'general', 'نوع سند'),
                    'description' => $notes('description', 500),
                    'lines' => self::lines($in['lines'] ?? [], static fn (array $l) => [
                        'account_id' => $S::ref('acc_accounts', $l['account_id'] ?? 0, $wid, $cid, true, 'حساب'),
                        'party_id' => $S::ref('acc_parties', $l['party_id'] ?? 0, $wid, $cid, false, 'طرف حساب'),
                        'cost_center_id' => $S::ref('acc_cost_centers', $l['cost_center_id'] ?? 0, $wid, $cid, false, 'مرکز هزینه'),
                        'project_id' => $S::ref('acc_projects', $l['project_id'] ?? 0, $wid, $cid, false, 'پروژه'),
                        'debit' => $S::number($l['debit'] ?? 0, 0, null, 'بدهکار'),
                        'credit' => $S::number($l['credit'] ?? 0, 0, null, 'بستانکار'),
                        'description' => $S::text($l['description'] ?? '', 255),
                    ]),
                ];
            case 'ar_receipt':
            case 'ap_payment':
                $dateKey = $kind === 'ar_receipt' ? 'receipt_date' : 'payment_date';

                return [
                    'party_id' => $party(),
                    'cash_account_id' => $S::ref('acc_cash_accounts', $in['cash_account_id'] ?? 0, $wid, $cid, true, 'حساب خزانه'),
                    'payment_method' => $S::text($in['payment_method'] ?? 'bank_transfer', 30),
                    $dateKey => $S::date($in[$dateKey] ?? '', true, 'تاریخ'),
                    'amount' => number_format($S::number($in['amount'] ?? 0, 0.01, null, 'مبلغ'), 2, '.', ''),
                    'description' => $notes('description', 500),
                ];
            case 'bom':
                return [
                    'code' => $S::text($in['code'] ?? '', 80, true, 'کد'),
                    'output_item_id' => $S::ref('acc_items', $in['output_item_id'] ?? 0, $wid, $cid, true, 'محصول'),
                    'output_qty' => $S::number($in['output_qty'] ?? 1, 0.0001, null, 'مقدار خروجی'),
                    'notes' => $notes(),
                    'lines' => self::lines($in['lines'] ?? [], static fn (array $l) => [
                        'component_item_id' => $S::ref('acc_items', $l['component_item_id'] ?? 0, $wid, $cid, true, 'جزء'),
                        'quantity_per' => $S::number($l['quantity_per'] ?? 0, 0.0001, null, 'مقدار مصرف'),
                        'scrap_percent' => $S::number($l['scrap_percent'] ?? 0, 0, 100, 'درصد ضایعات'),
                    ]),
                ];
            case 'plan':
                return [
                    'bom_id' => $S::ref('erp_production_boms', $in['bom_id'] ?? 0, $wid, $cid, true, 'فرمول ساخت'),
                    'warehouse_id' => $S::ref('acc_warehouses', $in['warehouse_id'] ?? 0, $wid, $cid, true, 'انبار'),
                    'planned_qty' => $S::number($in['planned_qty'] ?? 0, 0.0001, null, 'مقدار برنامه'),
                    'target_date' => (string) $S::date($in['target_date'] ?? '', false, 'تاریخ هدف'),
                    'notes' => $notes(),
                ];
            case 'mf_order':
                return [
                    'bom_id' => $S::ref('erp_production_boms', $in['bom_id'] ?? 0, $wid, $cid, true, 'فرمول ساخت'),
                    'raw_warehouse_id' => $S::ref('acc_warehouses', $in['raw_warehouse_id'] ?? 0, $wid, $cid, true, 'انبار مواد'),
                    'fg_warehouse_id' => $S::ref('acc_warehouses', $in['fg_warehouse_id'] ?? ($in['raw_warehouse_id'] ?? 0), $wid, $cid, true, 'انبار محصول'),
                    'planned_qty' => (string) $S::number($in['planned_qty'] ?? 0, 0.0001, null, 'مقدار'),
                    'order_no' => $S::text($in['order_no'] ?? '', 80),
                    'notes' => $notes(),
                ];
            case 'industrial_bom':
                return [
                    'code' => $S::text($in['code'] ?? '', 100, true, 'کد BOM'),
                    'name' => $S::text($in['name'] ?? '', 190, true, 'نام فرمول'),
                    'product_item_id' => $S::ref('acc_items', $in['product_item_id'] ?? 0, $wid, $cid, true, 'محصول'),
                    'version_no' => $S::text($in['version_no'] ?? '', 50),
                    'output_qty' => $S::number($in['output_qty'] ?? 1, 0.0001, null, 'مقدار خروجی'),
                    'lines' => self::lines($in['lines'] ?? [], static fn (array $l) => [
                        'material_item_id' => $S::ref('acc_items', $l['material_item_id'] ?? 0, $wid, $cid, true, 'ماده'),
                        'unit_id' => $S::ref('acc_units', $l['unit_id'] ?? 0, $wid, $cid, false, 'واحد'),
                        'quantity' => $S::number($l['quantity'] ?? 0, 0.0001, null, 'مقدار'),
                        'waste_percent' => $S::number($l['waste_percent'] ?? 0, 0, 100, 'درصد ضایعات'),
                        'stage_no' => (int) $S::number($l['stage_no'] ?? 1, 1, null, 'مرحله'),
                    ]),
                ];
            case 'industrial_order':
                return [
                    'order_no' => $S::text($in['order_no'] ?? '', 100, true, 'شماره دستور'),
                    'product_item_id' => $S::ref('acc_items', $in['product_item_id'] ?? 0, $wid, $cid, true, 'محصول'),
                    'bom_id' => $S::ref('acc_boms', $in['bom_id'] ?? 0, $wid, $cid, false, 'BOM صنعتی'),
                    'planned_qty' => $S::number($in['planned_qty'] ?? 0, 0, null, 'مقدار برنامه'),
                    'actual_qty' => $S::number($in['actual_qty'] ?? 0, 0, null, 'مقدار واقعی'),
                    'raw_warehouse_id' => $S::ref('acc_warehouses', $in['raw_warehouse_id'] ?? 0, $wid, $cid, false, 'انبار مواد'),
                    'finished_warehouse_id' => $S::ref('acc_warehouses', $in['finished_warehouse_id'] ?? 0, $wid, $cid, false, 'انبار محصول'),
                    'cost_center_id' => $S::ref('acc_cost_centers', $in['cost_center_id'] ?? 0, $wid, $cid, false, 'مرکز هزینه'),
                    'project_id' => $S::ref('acc_projects', $in['project_id'] ?? 0, $wid, $cid, false, 'پروژه'),
                    'start_date' => (string) $S::date($in['start_date'] ?? '', false, 'شروع'),
                    'end_date' => (string) $S::date($in['end_date'] ?? '', false, 'پایان'),
                    'status' => $S::choice($in['status'] ?? '', ['planned', 'in_progress', 'completed', 'canceled'], 'planned', 'وضعیت'),
                    'material_cost' => $S::number($in['material_cost'] ?? 0, 0, null, 'مواد مستقیم'),
                    'labor_cost' => $S::number($in['labor_cost'] ?? 0, 0, null, 'دستمزد مستقیم'),
                    'overhead_cost' => $S::number($in['overhead_cost'] ?? 0, 0, null, 'سربار'),
                    'subcontract_cost' => $S::number($in['subcontract_cost'] ?? 0, 0, null, 'پیمانکار'),
                    'scrap_cost' => $S::number($in['scrap_cost'] ?? 0, 0, null, 'ضایعات'),
                ];
            case 'trade_case':
                return [
                    'purchase_doc_id' => $S::ref('acc_purchase_docs', $in['purchase_doc_id'] ?? 0, $wid, $cid, true, 'سند خرید'),
                    'incoterm' => $S::text($in['incoterm'] ?? '', 10, true, 'اینکوترمز'),
                    'currency_code' => strtoupper($S::text($in['currency_code'] ?? 'IRR', 3, true, 'ارز')),
                    'fx_rate_to_irr' => $S::number($in['fx_rate_to_irr'] ?? 0, 0, null, 'نرخ تبدیل'),
                    'proforma_no' => $S::text($in['proforma_no'] ?? '', 120),
                    'proforma_date' => (string) $S::date($in['proforma_date'] ?? ''),
                    'origin_country' => $S::text($in['origin_country'] ?? '', 120),
                    'destination_country' => $S::text($in['destination_country'] ?? '', 120),
                    'notes' => $notes(),
                ];
            case 'trade_shipment':
                return [
                    'trade_case_id' => $S::ref('acc_trade_cases', $in['trade_case_id'] ?? 0, $wid, $cid, true, 'پرونده بازرگانی'),
                    'shipment_no' => $S::text($in['shipment_no'] ?? '', 120),
                    'mode' => $S::choice($in['mode'] ?? '', ['sea', 'air', 'road', 'rail', 'courier'], 'sea', 'روش حمل'),
                    'carrier' => $S::text($in['carrier'] ?? '', 190),
                    'forwarder' => $S::text($in['forwarder'] ?? '', 190),
                    'tracking_no' => $S::text($in['tracking_no'] ?? '', 190),
                    'origin_location' => $S::text($in['origin_location'] ?? '', 190),
                    'destination_location' => $S::text($in['destination_location'] ?? '', 190),
                    'etd' => (string) $S::date($in['etd'] ?? '', false, 'ETD'),
                    'eta' => (string) $S::date($in['eta'] ?? '', false, 'ETA'),
                    'ata' => (string) $S::date($in['ata'] ?? '', false, 'ATA'),
                    'status' => $S::choice($in['status'] ?? '', ['planned', 'booked', 'in_transit', 'arrived', 'customs', 'cleared', 'delivered', 'canceled'], 'planned', 'وضعیت حمل'),
                    'package_count' => (int) $S::number($in['package_count'] ?? 0, 0, null, 'تعداد بسته'),
                    'gross_weight_kg' => $S::number($in['gross_weight_kg'] ?? 0, 0, null, 'وزن ناخالص'),
                    'notes' => $notes(),
                ];
            case 'trade_cost':
                return [
                    'trade_case_id' => $S::ref('acc_trade_cases', $in['trade_case_id'] ?? 0, $wid, $cid, true, 'پرونده بازرگانی'),
                    'shipment_id' => $S::ref('acc_trade_shipments', $in['shipment_id'] ?? 0, $wid, $cid, false, 'محموله'),
                    'cost_type' => $S::choice($in['cost_type'] ?? '', ['freight', 'insurance', 'customs_duty', 'import_tax', 'brokerage', 'handling', 'storage', 'inspection', 'bank_fee', 'other'], 'freight', 'نوع هزینه'),
                    'basis' => $S::choice($in['basis'] ?? '', ['estimated', 'actual'], 'estimated', 'مبنای هزینه'),
                    'amount' => $S::number($in['amount'] ?? 0, 0.01, null, 'مبلغ'),
                    'currency_code' => strtoupper($S::text($in['currency_code'] ?? 'IRR', 3, true, 'ارز')),
                    'fx_rate_to_irr' => $S::number($in['fx_rate_to_irr'] ?? 0, 0, null, 'نرخ تبدیل'),
                    'reference_no' => $S::text($in['reference_no'] ?? '', 190),
                    'notes' => $notes(),
                ];
            case 'trade_milestone':
                return [
                    'trade_case_id' => $S::ref('acc_trade_cases', $in['trade_case_id'] ?? 0, $wid, $cid, true, 'پرونده بازرگانی'),
                    'shipment_id' => $S::ref('acc_trade_shipments', $in['shipment_id'] ?? 0, $wid, $cid, false, 'محموله'),
                    'milestone_type' => $S::choice($in['milestone_type'] ?? '', ['booking', 'departed', 'arrived', 'customs_entry', 'customs_assessment', 'customs_paid', 'customs_release', 'warehouse_received'], 'booking', 'نوع نقطه عطف'),
                    'planned_date' => (string) $S::date($in['planned_date'] ?? '', false, 'تاریخ برنامه'),
                    'actual_date' => (string) $S::date($in['actual_date'] ?? '', false, 'تاریخ واقعی'),
                    'reference_no' => $S::text($in['reference_no'] ?? '', 190),
                    'notes' => $notes(),
                ];
            case 'workflow':
                return [
                    'code' => $S::text($in['code'] ?? '', 80, true, 'کد'),
                    'title' => $S::text($in['title'] ?? '', 190, true, 'عنوان'),
                    'category' => $S::text($in['category'] ?? '', 40) ?: 'other',
                    'template' => $S::text($in['template_key'] ?? '', 60),
                    'description' => $notes('description'),
                ];
            case 'crm_opportunity':
                return [
                    'party_id' => $party(),
                    'title' => $S::text($in['title'] ?? '', 255, true, 'عنوان'),
                    'stage' => $S::text($in['stage'] ?? '', 40) ?: 'qualification',
                    'amount_irr' => $S::number($in['amount_irr'] ?? 0),
                    'probability' => $S::number($in['probability'] ?? 50, 0, 100, 'احتمال'),
                    'expected_close_date' => (string) $S::date($in['expected_close_date'] ?? ''),
                    'notes' => $notes(),
                ];
            case 'crm_activity':
                return [
                    'party_id' => $party(),
                    'activity_type' => $S::text($in['activity_type'] ?? '', 40) ?: 'task',
                    'subject' => $S::text($in['subject'] ?? '', 255, true, 'موضوع'),
                    'activity_date' => (string) $S::date($in['activity_date'] ?? ''),
                    'due_date' => (string) $S::date($in['due_date'] ?? ''),
                    'notes' => $notes(),
                ];
            case 'crm_contact':
                return [
                    'party_id' => $party(),
                    'full_name' => $S::text($in['full_name'] ?? '', 190, true, 'نام'),
                    'job_title' => $S::text($in['job_title'] ?? '', 120),
                    'mobile' => $S::text($in['mobile'] ?? '', 40),
                    'phone' => $S::text($in['phone'] ?? '', 40),
                    'email' => $S::text($in['email'] ?? '', 190),
                    'notes' => $notes('notes', 1000),
                ];
            case 'master_proposal':
                $entity = $S::choice($in['entity'] ?? '', ['customer', 'supplier', 'product'], 'customer', 'موجودیت');
                $data = ['name' => $S::text($in['name'] ?? '', 190, true, 'نام')];
                $code = $S::text($in['code'] ?? '', 80, $entity === 'product', 'کد');
                if ($code !== '') {
                    $data['code'] = $code;
                }
                if ($entity !== 'product' && ($mobile = $S::text($in['mobile'] ?? '', 80)) !== '') {
                    $data['mobile'] = $mobile;
                }

                return ['entity' => $entity, 'operation' => 'create', 'data' => $data, 'note' => $notes('note', 1000)];
        }

        throw new RuntimeException('shell_draft_not_allowed');
    }

    public static function update(string $kind, int $wid, int $cid, int $uid, int $id, array $input): int
    {
        if ($kind !== 'voucher') {
            throw new RuntimeException('permission_denied');
        }
        $permission = self::PERMISSIONS[$kind] ?? throw new RuntimeException('shell_draft_not_allowed');
        ShellFormSupport::assertScope($wid, $cid, $uid, $permission);
        $voucherNo = ShellFormSupport::text($input['voucher_no'] ?? '', 100);
        if ($voucherNo === '') {
            $st = pdo()->prepare('SELECT voucher_no FROM acc_vouchers WHERE id=? AND workspace_id=? AND company_id=? LIMIT 1');
            $st->execute([$id, $wid, $cid]);
            $voucherNo = (string) $st->fetchColumn();
            if ($voucherNo === '') {
                throw new RuntimeException('سند حسابداری پیدا نشد.');
            }
            $input['voucher_no'] = $voucherNo;
        }
        $args = self::args($kind, $wid, $cid, $input);
        VoucherDomain::updateDraft($wid, $cid, $uid, $id, $args);

        return $id;
    }

    public static function delete(string $kind, int $wid, int $cid, int $uid, int $id): void
    {
        if (!in_array($kind, ['sales', 'purchase', 'voucher'], true)) {
            throw new RuntimeException('permission_denied');
        }
        $permission = self::PERMISSIONS[$kind] ?? throw new RuntimeException('shell_draft_not_allowed');
        ShellFormSupport::assertScope($wid, $cid, $uid, $permission);
        match ($kind) {
            'sales' => OrderToCashDomain::deleteOrCancelSalesDraft($wid, $cid, $uid, $id),
            'purchase' => PurchaseDocumentDomain::deleteDraft($wid, $cid, $uid, $id),
            'voucher' => VoucherDomain::deleteDraft($wid, $cid, $uid, $id),
        };
    }

    private static function lines($lines, callable $map): array
    {
        if (!is_array($lines) || !$lines) {
            throw new RuntimeException('حداقل یک ردیف لازم است.');
        }
        if (count($lines) > 50) {
            throw new RuntimeException('حداکثر ۵۰ ردیف مجاز است.');
        }
        $out = [];
        foreach ($lines as $line) {
            if (!is_array($line)) {
                throw new RuntimeException('ردیف نامعتبر است.');
            }
            $out[] = $map($line);
        }

        return $out;
    }
}
