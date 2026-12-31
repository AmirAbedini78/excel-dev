<?php

namespace Modules\AiBridge\Support;

use RuntimeException;
use Throwable;

/**
 * Projects read-only excel-dev domain reports into labeled sections.
 * Only allowlisted columns leave the kernel. Write-on-read helpers
 * (PurchaseMatchingDomain::companyPolicy, CostingAccountingDomain::wipFgGlPolicy) are not called.
 */
class DomainSurfaceReader
{
    private const DETAIL_LIMIT = 10;

    /**
     * @return array{summary: list<array{label:string,value:mixed}>, sections: list<array<string, mixed>>, notes: list<string>}
     */
    public static function read(string $kind, int $wid, int $cid, int $uid): array
    {
        return match ($kind) {
            'p2p' => self::p2p($wid, $cid),
            'costing' => self::costing($wid, $cid),
            'bi' => self::bi($wid, $cid),
            'workflows' => self::workflows($wid, $cid, $uid),
            'production' => self::production($wid, $cid),
            'trade' => self::trade($wid, $cid),
            'procurement' => self::procurement($wid, $cid),
            'trading_cockpit' => self::tradingCockpit($wid, $cid),
            'manufacturing_cockpit' => self::manufacturingCockpit($wid, $cid),
            'operations' => self::operations($wid, $cid),
            default => throw new RuntimeException('unknown_surface'),
        };
    }

    private static function p2p(int $wid, int $cid): array
    {
        $orders = \PurchaseMatchingDomain::orders($wid, $cid);
        $bills = \PurchaseMatchingDomain::bills($wid, $cid);
        $policy = \PurchaseMatchingDomain::readPolicy($wid, $cid);
        $lines = [];
        $notes = [
            'سطرهای تطبیق برای حداکثر '.self::DETAIL_LIMIT.' سفارش اخیر خوانده می‌شود.',
            'رد، اصلاح و سیاست تطبیق از جزئیات صورتحساب یا همین صفحه پیشنهاد/ذخیره می‌شود. ثبت مالی فاکتور تطبیق‌شده روی سند خرید انجام می‌شود.',
        ];
        foreach (array_slice($orders, 0, self::DETAIL_LIMIT) as $order) {
            try {
                foreach (\PurchaseMatchingDomain::preview($wid, $cid, (int) $order['id'])['lines'] as $line) {
                    $lines[] = ['document_no' => $order['document_no']] + $line;
                }
            } catch (Throwable) {
                $notes[] = 'تطبیق سفارش '.$order['document_no'].' قابل خواندن نبود.';
            }
        }

        return self::payload(
            [
                'سفارش‌های خرید' => count($orders),
                'صورتحساب‌های تأمین‌کننده' => count($bills),
                'اجبار تطبیق کالایی' => (int) $policy['enforce_goods_match'] === 1 ? 'فعال' : 'خاموش',
                'فاکتور خدمات دستی' => (int) $policy['allow_service_manual'] === 1 ? 'مجاز' : 'مسدود',
            ],
            [
                self::section('policy', 'سیاست تطبیق شرکت', [[
                    'enforce_goods_match' => (int) $policy['enforce_goods_match'] === 1 ? 'فعال' : 'خاموش',
                    'allow_service_manual' => (int) $policy['allow_service_manual'] === 1 ? 'مجاز' : 'مسدود',
                    'module_enabled' => (int) $policy['module_enabled'] === 1 ? 'فعال' : 'خاموش',
                    'updated_at' => $policy['updated_at'] ?? '—',
                ]], [
                    'enforce_goods_match' => 'اجبار تطبیق کالایی',
                    'allow_service_manual' => 'فاکتور خدمات دستی',
                    'module_enabled' => 'ماژول تطبیق',
                    'updated_at' => 'آخرین به‌روزرسانی',
                ]),
                self::section('orders', 'سفارش‌های خرید کالا', $orders, [
                    'document_no' => 'شماره', 'document_date' => 'تاریخ', 'supplier_name' => 'تأمین‌کننده',
                    'workflow_status' => 'وضعیت', 'receipt_count' => 'رسیدهای ثبت‌شده',
                ]),
                self::section('match_lines', 'وضعیت تطبیق سطرها', $lines, [
                    'document_no' => 'سفارش', 'item_id' => 'کالا', 'quantity' => 'سفارش‌شده',
                    'accepted_qty' => 'پذیرفته‌شده', 'billed_qty' => 'صورتحساب‌شده', 'invoiceable_qty' => 'قابل صورتحساب',
                ]),
                self::section('bills', 'صورتحساب‌های تأمین‌کننده', $bills, [
                    'supplier_invoice_no' => 'شماره تأمین‌کننده', 'order_no' => 'سفارش', 'supplier_name' => 'تأمین‌کننده',
                    'invoice_date' => 'تاریخ', 'total_amount' => 'مبلغ', 'status' => 'وضعیت تطبیق',
                ]),
            ],
            $notes
        );
    }

    private static function costing(int $wid, int $cid): array
    {
        $recon = \CostingAccountingDomain::reconcileSubledgerVsGl($wid, $cid);
        $dupes = \CostingAccountingDomain::detectDuplicatePostingKeys($wid, $cid);
        $rollups = [];
        $notes = ['ثبت دفترکل کار در جریان ساخت و محصول نهایی در این نسخه مسدود است. مبالغ موقت به‌عنوان بهای واقعی نمایش داده نمی‌شوند.'];
        foreach (\ManufacturingExecutionDomain::listOrders($wid, $cid, self::DETAIL_LIMIT) as $order) {
            try {
                $rollups[] = ['order_no' => $order['order_no'], 'output_name' => $order['output_name']]
                    + \CostingAccountingDomain::rollupProductionMaterialCost($wid, $cid, (int) $order['id']);
            } catch (Throwable) {
                $notes[] = 'بهای مواد دستور '.$order['order_no'].' قابل محاسبه نبود.';
            }
        }

        return self::payload(
            [
                'ردیف‌های تطبیق' => $recon['row_count'],
                'مغایرت‌ها' => $recon['failure_count'],
                'بیشترین اختلاف (ریال)' => $recon['max_abs_diff_irr'],
                'کلیدهای ثبت تکراری' => $dupes['duplicate_ap_invoice_keys'] + $dupes['duplicate_ap_idempotency_keys'] + $dupes['duplicate_ap_voucher_keys'],
            ],
            [
                self::section('reconciliation', 'تطبیق دفتر معین و دفترکل', $recon['rows'], [
                    'scope' => 'دامنه', 'voucher_id' => 'سند', 'invoice_doc_id' => 'صورتحساب',
                    'line_debit_irr' => 'بدهکار', 'line_credit_irr' => 'بستانکار', 'posted_net_irr' => 'خالص ثبت‌شده',
                    'outstanding_irr' => 'مانده', 'ok' => 'منطبق',
                ]),
                self::section('production_cost', 'بهای مواد دستورهای ساخت', $rollups, [
                    'order_no' => 'دستور', 'output_name' => 'محصول', 'classification' => 'طبقه ارزش‌گذاری',
                    'issue_count' => 'حواله‌ها', 'posted_actual_total_irr' => 'بهای واقعی ثبت‌شده',
                    'provisional_total_irr' => 'بهای موقت', 'fg_quantity' => 'محصول رسیدشده',
                ]),
            ],
            $notes
        );
    }

    private static function bi(int $wid, int $cid): array
    {
        $summary = \BusinessIntelligenceDomain::supplierPerformanceSummary($wid, $cid);
        $notes = [];
        foreach ((array) ($summary['limitations'] ?? []) as $note) {
            $notes[] = $note === 'no_confirmed_purchase_history' ? 'در این بازه سابقه خرید تأییدشده وجود ندارد.' : (string) $note;
        }
        $sections = [
            self::section('suppliers', 'عملکرد تأمین‌کنندگان', $summary['rows'] ?? [], [
                'code' => 'کد', 'name' => 'تأمین‌کننده', 'purchase_document_count' => 'اسناد خرید',
                'purchase_net_total' => 'خالص خرید', 'ordered_qty' => 'سفارش‌شده', 'accepted_qty' => 'پذیرفته‌شده',
                'open_qty' => 'باز', 'high_risk_cases' => 'پرونده پرریسک', 'max_delay_days' => 'بیشترین تأخیر (روز)',
            ]),
        ];

        $case = \TradeDomain::searchCases($wid, $cid, '')[0] ?? null;
        if ($case !== null) {
            try {
                $impact = \BusinessIntelligenceDomain::shipmentCommitmentImpact($wid, $cid, ['trade_case_id' => (int) $case['id']]);
                $sections[] = self::section('exposure', 'تعهد کالایی آخرین پرونده بازرگانی '.$case['case_no'], $impact['item_exposure'] ?? [], [
                    'item_code' => 'کد', 'item_name' => 'کالا', 'available' => 'قابل دسترس',
                    'trade_case_open_inbound' => 'ورودی باز پرونده', 'outstanding_sales_qty' => 'فروش باز',
                    'uncovered_after_current_available' => 'پوشش‌داده‌نشده',
                ]);
                $notes[] = 'هم‌پوشانی کالا و تعهد فروش نشانه وابستگی است و ادعای اثر قطعی تأخیر نیست.';
            } catch (Throwable $e) {
                report($e);
                $notes[] = 'تعهد کالایی پرونده بازرگانی '.$case['case_no'].' در این نسخه هسته قابل محاسبه نبود.';
            }
        }

        return self::payload(
            ['از تاریخ' => $summary['period']['start_date'] ?? null, 'تا تاریخ' => $summary['period']['end_date'] ?? null],
            $sections,
            $notes
        );
    }

    private static function workflows(int $wid, int $cid, int $uid): array
    {
        $stats = \WorkflowDomain::stats($wid, $cid, $uid);

        return self::payload(
            ['پرونده باز' => $stats['open'], 'معوق' => $stats['overdue'], 'ایجادشده توسط من' => $stats['mine'], 'قابل بررسی من' => $stats['reviewable']],
            [
                self::section('definitions', 'تعریف فرآیندها', \WorkflowDomain::definitions($wid, $cid), [
                    'code' => 'کد', 'title' => 'عنوان', 'category' => 'دسته', 'steps_count' => 'گام‌ها', 'status' => 'وضعیت',
                ]),
                self::section('cases', 'پرونده‌های فرآیند', \WorkflowDomain::cases($wid, $cid, 'all'), [
                    'code' => 'کد', 'title' => 'عنوان', 'process_title' => 'فرآیند', 'step_title' => 'گام جاری',
                    'due_at' => 'سررسید', 'status' => 'وضعیت',
                ]),
            ],
            ['ایجاد فرآیند، افزودن مرحله و تصمیم پرونده از صفحه جزئیات تعریف یا پرونده فرآیند انجام می‌شود.']
        );
    }

    private static function production(int $wid, int $cid): array
    {
        $boms = \ProductionDomain::listBoms($wid, $cid);
        $plans = \ProductionDomain::listPlans($wid, $cid);
        $orders = \ManufacturingExecutionDomain::listOrders($wid, $cid);

        return self::payload(
            ['فرمول‌های ساخت' => count($boms), 'برنامه‌ها' => count($plans), 'دستورهای ساخت' => count($orders)],
            [
                self::section('orders', 'دستورهای ساخت و محصول نهایی', $orders, [
                    'order_no' => 'شماره', 'output_name' => 'محصول', 'bom_code' => 'فرمول', 'planned_qty' => 'برنامه',
                    'received_fg_qty' => 'محصول رسیدشده', 'accepted_qc_qty' => 'پذیرفته کیفیت', 'status' => 'وضعیت',
                ]),
                self::section('plans', 'برنامه‌های تولید', $plans, [
                    'output_name' => 'محصول', 'bom_code' => 'فرمول', 'warehouse_name' => 'انبار',
                    'planned_qty' => 'مقدار', 'target_date' => 'موعد', 'status' => 'وضعیت',
                ]),
                self::section('boms', 'فرمول‌های ساخت', $boms, [
                    'code' => 'کد', 'revision' => 'نسخه', 'output_name' => 'محصول', 'output_qty' => 'خروجی',
                    'component_count' => 'اجزا', 'status' => 'وضعیت',
                ]),
            ],
            ['فرمول‌های صنعتی قدیمی در فهرست «فرمول‌های صنعتی» دیده می‌شوند. حواله مواد و رسید محصول از این صفحه انجام نمی‌شود.']
        );
    }

    private static function trade(int $wid, int $cid): array
    {
        $cases = \TradeDomain::searchCases($wid, $cid, '');
        $risk = \TradeDomain::riskSummary($wid, $cid);

        return self::payload(
            ['پرونده‌ها' => count($cases), 'پرونده‌های دارای ریسک' => $risk['risk_count']],
            [
                self::section('cases', 'پرونده‌های بازرگانی', $cases, [
                    'case_no' => 'شماره', 'purchase_document_no' => 'سند خرید', 'supplier_name' => 'تأمین‌کننده',
                    'latest_shipment_no' => 'آخرین محموله', 'latest_eta' => 'زمان رسیدن', 'status' => 'وضعیت',
                ]),
                self::section('risk', 'ریسک پرونده‌های فعال', $risk['rows'], [
                    'case_no' => 'شماره', 'delay_days' => 'تأخیر (روز)', 'clearance_status' => 'ترخیص',
                    'projected_landed_total_irr' => 'بهای تمام‌شده برآوردی', 'risk_level' => 'سطح ریسک',
                ]),
            ],
            ['ثبت دفترکل ارزی، گمرکی و مالیات واردات در این نسخه فعال نیست.']
        );
    }

    private static function tradingCockpit(int $wid, int $cid): array
    {
        $pipe = \DashboardTradingCockpit::pipeline($wid, $cid, self::DETAIL_LIMIT);
        $counts = (array) ($pipe['counts'] ?? []);
        $pipelineRows = [];
        foreach ((array) ($pipe['rows'] ?? []) as $r) {
            $paymentClaim = '—';
            if (! empty($r['payment']) && is_array($r['payment'])) {
                $paymentClaim = (string) ($r['payment']['claim'] ?? $r['payment']['status'] ?? '—');
            }
            $pipelineRows[] = [
                'document_no' => $r['document_no'] ?? '',
                'document_date' => $r['document_date'] ?? null,
                'supplier_name' => $r['supplier_name'] ?? '',
                'po_status' => $r['po_status'] ?? '',
                'receipt_count' => $r['receipt_count'] ?? 0,
                'stage_label' => $r['stage_label'] ?? '',
                'payment_claim' => $paymentClaim,
            ];
        }

        $lifecycleRows = [];
        $notes = (array) ($pipe['warnings'] ?? []);
        foreach (array_slice((array) ($pipe['rows'] ?? []), 0, self::DETAIL_LIMIT) as $r) {
            $poId = (int) ($r['po_id'] ?? 0);
            if ($poId < 1) {
                continue;
            }
            try {
                $life = \TradingCockpitDomain::poLifecycle($wid, $cid, $poId);
                foreach ((array) ($life['timeline'] ?? []) as $step) {
                    $lifecycleRows[] = [
                        'po_document_no' => $r['document_no'] ?? '',
                        'step' => $step['step'] ?? '',
                        'label' => $step['label'] ?? '',
                        'status' => $step['status'] ?? '',
                        'qty' => $step['qty'] ?? null,
                        'amount_irr' => $step['amount_irr'] ?? null,
                    ];
                }
            } catch (Throwable $e) {
                $notes[] = 'خط لوله سفارش '.($r['document_no'] ?? $poId).' قابل خواندن نبود.';
            }
        }

        return self::payload(
            [
                'سفارش‌های خرید' => (int) ($counts['po'] ?? 0),
                'در انتظار رسید' => (int) ($counts['awaiting_receipt'] ?? 0),
                'در انتظار تطبیق' => (int) ($counts['awaiting_match'] ?? 0),
                'در انتظار ثبت AP' => (int) ($counts['awaiting_ap_post'] ?? 0),
                'در انتظار پرداخت/تخصیص' => (int) ($counts['awaiting_payment'] ?? 0),
                'پرداخت تخصیص‌شده' => (int) ($counts['allocated'] ?? 0),
            ],
            [
                self::section('pipeline', 'خط لوله TR-1 (سفارش تا پرداخت)', $pipelineRows, [
                    'document_no' => 'سفارش', 'document_date' => 'تاریخ', 'supplier_name' => 'تأمین‌کننده',
                    'po_status' => 'وضعیت PO', 'receipt_count' => 'رسید', 'stage_label' => 'مرحله',
                    'payment_claim' => 'وضعیت پرداخت',
                ]),
                self::section('po_lifecycle', 'زمان‌بندی poLifecycle', $lifecycleRows, [
                    'po_document_no' => 'سفارش', 'step' => 'گام', 'label' => 'شرح', 'status' => 'وضعیت',
                    'qty' => 'مقدار', 'amount_irr' => 'مبلغ (ریال)',
                ]),
            ],
            array_values(array_unique(array_merge([
                'میز بازرگانی فقط‌خواندنی است؛ ثبت موجودی، دفتر، پرداخت یا تخصیص از این صفحه انجام نمی‌شود.',
                'برچسب Paid از پرداخت تخصیص‌نیافته ساخته نمی‌شود.',
            ], $notes)))
        );
    }

    private static function manufacturingCockpit(int $wid, int $cid): array
    {
        $snap = \DashboardManufacturingCockpit::snapshot($wid, $cid);
        $counts = (array) ($snap['counts'] ?? []);
        $valuation = (array) (($snap['evidence']['valuation'] ?? []) ?: []);
        $policy = (string) ($valuation['policy'] ?? \DashboardManufacturingCockpit::VALUATION_DEFAULT);
        $glLabel = $policy === 'BLOCKED' ? 'GL_BLOCKED' : $policy;

        $blockRows = [];
        foreach ((array) ($snap['blocks'] ?? []) as $b) {
            $blockRows[] = [
                'key' => $b['key'] ?? '',
                'title' => $b['title'] ?? '',
                'detail' => $b['detail'] ?? '',
                'owner' => $b['owner'] ?? '',
            ];
        }

        $moveRows = [];
        foreach ((array) (($snap['evidence']['rows'] ?? []) ?: []) as $m) {
            $moveRows[] = [
                'movement_date' => $m['movement_date'] ?? null,
                'movement_type' => $m['movement_type'] ?? '',
                'direction' => $m['direction'] ?? '',
                'quantity' => $m['quantity'] ?? null,
                'reference_no' => $m['reference_no'] ?? '',
                'status' => $m['status'] ?? '',
            ];
        }

        return self::payload(
            [
                'فرمول‌های ساخت' => (int) ($counts['boms'] ?? 0),
                'برنامه تولید' => (int) ($counts['plans'] ?? 0),
                'مصرف مواد' => (int) ($counts['issues'] ?? 0),
                'رسید محصول' => (int) ($counts['fg_receipts'] ?? 0),
                'ارزش‌گذاری GL' => $glLabel,
            ],
            [
                self::section('plans', 'برنامه‌های تولید', (array) ($snap['plans'] ?? []), [
                    'bom_code' => 'فرمول', 'output_name' => 'محصول', 'warehouse_name' => 'انبار',
                    'planned_qty' => 'مقدار', 'target_date' => 'موعد', 'stage_label' => 'مرحله',
                ]),
                self::section('boms', 'فرمول‌های ساخت', (array) ($snap['boms'] ?? []), [
                    'code' => 'کد', 'revision' => 'نسخه', 'output_name' => 'محصول', 'component_count' => 'اجزا', 'status' => 'وضعیت',
                ]),
                self::section('movements', 'شواهد حرکت انبار تولید', $moveRows, [
                    'movement_date' => 'تاریخ', 'movement_type' => 'نوع', 'direction' => 'جهت',
                    'quantity' => 'مقدار', 'reference_no' => 'مرجع', 'status' => 'وضعیت',
                ]),
                self::section('blocks', 'هشدارها و محدودیت‌ها', $blockRows, [
                    'title' => 'عنوان', 'detail' => 'جزئیات', 'owner' => 'مسئول',
                ]),
            ],
            [
                'میز تولید فقط‌خواندنی است؛ حواله مواد، رسید FG و ثبت دفتر از این صفحه انجام نمی‌شود.',
                'سیاست RC1: ارزش‌گذاری WIP/FG و ثبت GL ساخت مسدود است (GL_BLOCKED / UNVALUED).',
                (string) ($valuation['note'] ?? ''),
            ]
        );
    }

    private static function procurement(int $wid, int $cid): array
    {
        $pipeline = \InventoryDomain::purchasePipeline($wid, $cid, ['open_only' => true, 'limit' => 200]);
        $risk = \InventoryDomain::replenishmentRisk($wid, $cid, ['limit' => 50]);
        $orders = \TradingCockpitDomain::searchDomestic($wid, $cid)['rows'];

        return self::payload(
            ['سطرهای باز خرید' => $pipeline['open_line_count'], 'ورودی مورد انتظار' => $pipeline['total_open_quantity'], 'کالاهای دارای کمبود' => $risk['shortage_count']],
            [
                self::section('pipeline', 'ورودی مورد انتظار خرید', $pipeline['rows'], [
                    'document_no' => 'سند', 'document_date' => 'تاریخ', 'supplier_name' => 'تأمین‌کننده', 'item_name' => 'کالا',
                    'ordered_qty' => 'سفارش', 'accepted_qty' => 'پذیرفته', 'expected_inbound' => 'در راه', 'planned_warehouse_name' => 'انبار',
                ]),
                self::section('risk', 'پیشنهاد تأمین', $risk['rows'], [
                    'code' => 'کد', 'name' => 'کالا', 'available' => 'قابل دسترس', 'expected_inbound' => 'در راه',
                    'min_stock' => 'حداقل', 'suggested_replenishment' => 'پیشنهاد تأمین',
                ]),
                self::section('orders', 'چرخه سفارش‌های خرید داخلی', $orders, [
                    'document_no' => 'سفارش', 'document_date' => 'تاریخ', 'supplier_name' => 'تأمین‌کننده',
                    'po_net_total_irr' => 'مبلغ', 'accepted_qty' => 'پذیرفته', 'bill_count' => 'صورتحساب‌ها', 'workflow_status' => 'وضعیت',
                ]),
            ],
            ['رسید انبار و ثبت پرداخت از این صفحه انجام نمی‌شود.']
        );
    }

    private static function operations(int $wid, int $cid): array
    {
        $d = \ErpSuiteDomain::dashboard($wid, $cid);
        $sections = [];
        $map = [
            'tasks' => ['projects.view', 'وظایف پروژه', ['title' => 'عنوان', 'due_date' => 'سررسید', 'priority' => 'اولویت', 'status' => 'وضعیت']],
            'tickets' => ['service.view', 'تیکت‌های خدمات', ['subject' => 'موضوع', 'due_date' => 'مهلت', 'priority' => 'اولویت', 'status' => 'وضعیت']],
            'leave' => ['hr.view', 'درخواست‌های مرخصی', ['leave_type' => 'نوع', 'starts_on' => 'از', 'ends_on' => 'تا', 'status' => 'وضعیت']],
            'expenses' => ['expenses.view', 'درخواست‌های هزینه', ['category' => 'نوع', 'claim_date' => 'تاریخ', 'amount' => 'مبلغ', 'status' => 'وضعیت']],
        ];
        foreach ($map as $entity => [$permission, $title, $columns]) {
            if (\Tenant::can($permission) && SorWriter::can($permission)) {
                $sections[] = self::section($entity, $title, \ErpSuiteDomain::listRecords($entity, $wid, $cid, 20), $columns);
            }
        }

        return self::payload(
            [
                'کارکنان فعال' => $d['employees'], 'وظایف معوق' => $d['overdue_tasks'], 'تیکت باز' => $d['open_tickets'],
                'مرخصی در انتظار' => $d['leave_pending'], 'هزینه در انتظار' => $d['expenses_pending'],
                'سبد پیش‌نویس' => $d['draft_carts'], 'دارایی فعال' => $d['assets'],
            ],
            $sections,
            ['این رکوردها عملیاتی‌اند و سند مالی یا انبار ایجاد نمی‌کنند.']
        );
    }

    private static function payload(array $summary, array $sections, array $notes): array
    {
        $items = [];
        foreach ($summary as $label => $value) {
            $items[] = ['label' => $label, 'value' => $value];
        }

        return ['summary' => $items, 'sections' => $sections, 'notes' => $notes];
    }

    private static function section(string $key, string $title, array $rows, array $columns): array
    {
        $projected = [];
        foreach ($rows as $row) {
            $out = [];
            foreach ($columns as $column => $label) {
                $out[$column] = $row[$column] ?? null;
            }
            $projected[] = $out;
        }

        $headers = [];
        foreach ($columns as $column => $label) {
            $headers[] = ['key' => $column, 'label' => $label];
        }

        return ['key' => $key, 'title' => $title, 'columns' => $headers, 'rows' => $projected];
    }
}
