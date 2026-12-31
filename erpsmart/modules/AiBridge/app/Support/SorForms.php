<?php

namespace Modules\AiBridge\Support;

use Modules\AiBridge\Fields\SorSelect;
use Modules\AiBridge\Services\RootAppGateway;
use Modules\Core\Fields\Date;
use Modules\Core\Fields\Field;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Fields\Textarea;
use Throwable;

/**
 * Maps SoR tables onto ShellFormDomain write families and builds ErpSmart form fields.
 */
class SorForms
{
    /** table => [family, entity] */
    public const TABLES = [
        'acc_parties' => ['master', 'parties'],
        'acc_items' => ['master', 'items'],
        'acc_item_groups' => ['master', 'item_groups'],
        'acc_units' => ['master', 'units'],
        'acc_cost_centers' => ['master', 'cost_centers'],
        'acc_projects' => ['master', 'projects'],
        'acc_warehouses' => ['master', 'warehouses'],
        'acc_accounts' => ['master', 'accounts'],
        'acc_cash_accounts' => ['treasury', 'cash_accounts'],
        'acc_fiscal_years' => ['master', 'fiscal_years'],
        'acc_company_profiles' => ['profile', 'company_profile'],
        'acc_sales_docs' => ['draft', 'sales'],
        'acc_purchase_docs' => ['draft', 'purchase'],
        'acc_vouchers' => ['draft', 'voucher'],
        'erp_ar_receipts' => ['draft', 'ar_receipt'],
        'erp_ap_payments' => ['draft', 'ap_payment'],
        'erp_production_boms' => ['draft', 'bom'],
        'erp_production_plans' => ['draft', 'plan'],
        'erp_mf_production_orders' => ['draft', 'mf_order'],
        'acc_boms' => ['draft', 'industrial_bom'],
        'acc_production_orders' => ['draft', 'industrial_order'],
        'acc_trade_cases' => ['draft', 'trade_case'],
        'acc_trade_shipments' => ['draft', 'trade_shipment'],
        'acc_trade_costs' => ['draft', 'trade_cost'],
        'acc_trade_milestones' => ['draft', 'trade_milestone'],
        'erp_workflow_definitions' => ['draft', 'workflow'],
        'crm_opportunities' => ['draft', 'crm_opportunity'],
        'crm_activities' => ['draft', 'crm_activity'],
        'crm_party_contacts' => ['draft', 'crm_contact'],
        'ai_action_proposals' => ['draft', 'master_proposal'],
        'companies' => ['workbench', 'companies'],
        'daily_plans' => ['workbench', 'daily_plans'],
        'monthly_plans' => ['workbench', 'monthly_plans'],
        'custom_fields' => ['legacy_field', 'custom_fields'],
        'portal_credentials' => ['legacy', 'portal_credentials'],
        'notes' => ['legacy', 'notes'],
        'phonebook_entries' => ['legacy', 'phonebook_entries'],
        'library_files' => ['legacy', 'library_files'],
    ];

    public static function boot(): bool
    {
        try {
            app(RootAppGateway::class)->kernel();

            return class_exists('ShellFormDomain');
        } catch (Throwable) {
            return false;
        }
    }

    public static function for(string $table): ?array
    {
        if (isset(self::TABLES[$table])) {
            return self::TABLES[$table];
        }
        if (! str_starts_with($table, 'erp_') || ! self::boot()) {
            return null;
        }
        foreach (\ErpSuiteDomain::entities() as $key => $def) {
            if ($def['table'] === $table && empty($def['canonical'])) {
                return ['suite', $key];
            }
        }
        foreach (\EnterpriseDomain::records() as $key => $def) {
            if ($def['table'] === $table && ! in_array($key, \ShellFormDomain::UNAVAILABLE_ENTERPRISE, true)) {
                return ['enterprise', $key];
            }
        }

        return null;
    }

    public static function permission(array $form, string $verb): ?string
    {
        return self::boot() ? \ShellFormDomain::permission($form[0], $form[1], $verb) : null;
    }

    public static function moduleEnabled(array $form): bool
    {
        $module = \ShellFormDomain::module($form[0], $form[1]);

        return SorModules::enabled($module);
    }

    public static function spec(array $form): array
    {
        if (! self::boot()) {
            return [];
        }
        [$family, $entity] = $form;

        $spec = match ($family) {
            'master' => \MasterDataDomain::formSpec($entity)['fields'],
            'profile' => self::profileSpec(),
            'treasury' => $entity === 'cash_accounts' ? \TreasuryCashDomain::formSpec() : [],
            'draft' => self::draftSpec($entity),
            'workbench' => self::workbenchSpec($entity),
            'legacy' => \WorkbenchSuiteDomain::spec($entity)['fields'],
            'legacy_field' => \WorkbenchDomain::legacyFieldSpec(),
            'suite' => self::domainSpec(\ErpSuiteDomain::spec($entity)['fields'], false),
            'enterprise' => [
                'code' => ['text', 'کد', ['required' => true, 'max' => 70]],
                'title' => ['text', 'عنوان', ['required' => true, 'max' => 190]],
            ] + self::domainSpec(\EnterpriseDomain::spec($entity)['fields'], true),
            default => [],
        };
        if (in_array($family, ['master', 'legacy_field', 'treasury', 'legacy'], true)) {
            foreach ($spec as $name => $def) {
                if ($def[0] === 'choice') {
                    $spec[$name][2]['preselect'] = true;
                }
            }
        }

        return $spec;
    }

    public static function field(string $name, array $spec): Field
    {
        [$kind, $label, $opts] = $spec;
        $field = match ($kind) {
            'textarea' => Textarea::make($name, $label),
            'number', 'int' => Numeric::make($name, $label)->precision($kind === 'int' ? 0 : 4),
            'date' => Date::make($name, $label),
            'choice' => SorSelect::make($name, $label)->choices($opts['options']),
            'ref' => SorSelect::make($name, $label)->relation($opts['table'], $opts['filter'] ?? null),
            default => Text::make($name, $label),
        };
        if (! empty($opts['required'])) {
            $field->required();
        }
        if (isset($opts['default'])) {
            $field->withDefaultValue($opts['default']);
        } elseif ($kind === 'choice' && (! empty($opts['required']) || ! empty($opts['preselect']))) {
            $field->withDefaultValue((string) array_key_first($opts['options']));
        }
        if (! empty($opts['help'])) {
            $field->help($opts['help']);
        }
        if ($field instanceof Numeric && (! empty($opts['iran_ledger_money']) || SorIranMoney::isMoneyAttribute($name))) {
            $field = SorIranMoney::applyLedgerMoneyDisplay($field);
        }

        return $field->disableInlineEdit();
    }

    private static function workbenchSpec(string $entity): array
    {
        $fields = \WorkbenchDomain::spec($entity)['fields'];
        $scope = ShellCompanyScope::current();
        if (! $scope) {
            return $fields;
        }
        $sets = [];
        foreach (\WorkbenchDomain::choiceSets($scope['workspace_id']) as $set) {
            $values = array_column(array_filter($set['values'], fn ($v) => $v['active']), 'value');
            $sets[$set['key']] = $values ?: $set['defaults'];
        }
        foreach ($fields as $name => [$kind, $label, $opts]) {
            $values = $sets[$opts['choices'] ?? ''] ?? [];
            if ($values) {
                $fields[$name] = ['choice', $label, $opts + ['options' => array_combine($values, $values), 'keep' => true]];
            }
        }

        return $fields;
    }

    private static function domainSpec(array $fields, bool $enterprise): array
    {
        $suiteRefs = [
            'employees' => 'erp_employees', 'projects' => 'acc_projects', 'tasks' => 'erp_project_tasks',
            'registers' => 'erp_pos_registers', 'carts' => 'erp_pos_carts', 'warehouses' => 'acc_warehouses',
            'parties' => 'acc_parties', 'items' => 'acc_items',
        ];
        $out = [];
        foreach ($fields as $name => $meta) {
            $opts = ['required' => ! empty($meta['required'])];
            $kind = match ($meta['type']) {
                'memo' => 'textarea',
                'date' => 'date',
                'money', 'qty', 'percent', 'hours', 'quantity', 'estimate' => 'number',
                'int', 'months' => 'int',
                'choice', 'select' => 'choice',
                'ref' => 'ref',
                default => 'text',
            };
            if ($meta['type'] === 'code') {
                $opts['help'] = 'حروف لاتین، عدد، خط تیره';
            }
            if ($kind === 'choice') {
                $opts['options'] = $meta['choices'];
            }
            if ($kind === 'ref') {
                if ($enterprise) {
                    [$table, , $state, $permission] = \EnterpriseDomain::refDef($meta['ref']);
                    $opts['table'] = $table;
                    $opts['filter'] = ShellCompanyScope::rootCan($permission)
                        ? ($state === 'active' ? 'active=1' : ($state === 'available' ? '1=1' : 'is_archived=0'))
                        : '1=0';
                } else {
                    $opts['table'] = $suiteRefs[$meta['ref']];
                }
            }
            if ($meta['type'] === 'money') {
                $opts['iran_ledger_money'] = true;
            }
            $out[$name] = [$kind, $meta['label'], $opts];
        }

        return $out;
    }

    public static function choiceLabel(string $value): string
    {
        return [
            'active' => 'فعال', 'inactive' => 'غیرفعال', 'draft' => 'پیش‌نویس', 'open' => 'باز',
            'closed' => 'بسته', 'done' => 'انجام‌شده', 'completed' => 'تکمیل‌شده', 'cancelled' => 'لغوشده',
            'pending' => 'در انتظار', 'approved' => 'تأییدشده', 'rejected' => 'ردشده', 'planned' => 'برنامه‌ریزی‌شده',
            'in_progress' => 'در حال انجام', 'low' => 'کم', 'medium' => 'متوسط', 'normal' => 'عادی',
            'high' => 'زیاد', 'urgent' => 'فوری', 'present' => 'حاضر', 'absent' => 'غایب', 'remote' => 'دورکاری',
            'annual' => 'استحقاقی', 'sick' => 'استعلاجی', 'unpaid' => 'بدون حقوق', 'resolved' => 'حل‌شده',
            'todo' => 'برای انجام', 'blocked' => 'مسدود', 'on_hold' => 'متوقف', 'submitted' => 'ارسال‌شده',
            'retired' => 'بازنشسته', 'disposed' => 'واگذارشده', 'maintenance' => 'تعمیرات', 'converted' => 'تبدیل‌شده',
        ][$value] ?? $value;
    }

    public static function lineSpec(string $kind): array
    {
        return match ($kind) {
            'sales', 'purchase' => array_filter([
                'item_id' => ['ref', 'کالا', ['table' => 'acc_items', 'required' => true]],
                'quantity' => ['number', 'مقدار', ['required' => true, 'default' => 1]],
                'unit_price' => ['number', 'فی', ['default' => 0, 'iran_ledger_money' => true]],
                'discount_amount' => ['number', 'تخفیف', ['default' => 0, 'iran_ledger_money' => true]],
                'tax_percent' => $kind === 'sales' ? ['number', 'درصد مالیات', ['default' => 0]] : null,
            ]),
            'voucher' => [
                'account_id' => ['ref', 'حساب', ['table' => 'acc_accounts', 'required' => true]],
                'party_id' => ['ref', 'طرف حساب', ['table' => 'acc_parties']],
                'cost_center_id' => ['ref', 'مرکز هزینه', ['table' => 'acc_cost_centers']],
                'project_id' => ['ref', 'پروژه', ['table' => 'acc_projects']],
                'debit' => ['number', 'بدهکار', ['default' => 0, 'iran_ledger_money' => true]],
                'credit' => ['number', 'بستانکار', ['default' => 0, 'iran_ledger_money' => true]],
                'description' => ['text', 'شرح ردیف', []],
            ],
            'bom' => [
                'component_item_id' => ['ref', 'جزء', ['table' => 'acc_items', 'required' => true]],
                'quantity_per' => ['number', 'مصرف', ['required' => true, 'default' => 1]],
                'scrap_percent' => ['number', 'درصد ضایعات', ['default' => 0]],
            ],
            'industrial_bom' => [
                'material_item_id' => ['ref', 'ماده', ['table' => 'acc_items', 'required' => true]],
                'unit_id' => ['ref', 'واحد', ['table' => 'acc_units']],
                'quantity' => ['number', 'مقدار', ['required' => true, 'default' => 1]],
                'waste_percent' => ['number', 'درصد ضایعات', ['default' => 0]],
                'stage_no' => ['int', 'مرحله', ['default' => 1]],
            ],
            default => [],
        };
    }

    private static function draftSpec(string $kind): array
    {
        $today = ['required' => true, 'default' => class_exists('Jalali') ? \Jalali::todayGregorian() : now('Asia/Tehran')->toDateString()];
        $party = fn (string $label, ?string $type = null) => ['ref', $label, array_filter([
            'table' => 'acc_parties', 'required' => true,
            'filter' => $type ? "active=1 AND party_type IN ('$type','both')" : null,
        ])];
        $notes = ['textarea', 'توضیحات', []];
        $cash = ['ref', 'صندوق/بانک', ['table' => 'acc_cash_accounts', 'required' => true]];
        $bom = ['ref', 'BOM تأییدشده', ['table' => 'erp_production_boms', 'filter' => "status='approved'", 'required' => true]];
        $wh = fn (string $label) => ['ref', $label, ['table' => 'acc_warehouses', 'required' => true]];
        $amount = ['number', 'مبلغ', ['required' => true, 'iran_ledger_money' => true]];

        return match ($kind) {
            'sales' => [
                'party_id' => $party('مشتری', 'customer'),
                'doc_type' => ['choice', 'نوع سند', ['default' => 'invoice', 'options' => ['preinvoice' => 'پیش‌فاکتور/سفارش فروش', 'invoice' => 'فاکتور فروش', 'return' => 'برگشت از فروش']]],
                'document_date' => ['date', 'تاریخ', $today],
                'due_date' => ['date', 'سررسید', []],
                'warehouse_id' => ['ref', 'انبار', ['table' => 'acc_warehouses']],
                'cost_center_id' => ['ref', 'مرکز هزینه', ['table' => 'acc_cost_centers']],
                'project_id' => ['ref', 'پروژه', ['table' => 'acc_projects']],
                'taxpayer_status' => ['choice', 'وضعیت مودیان', ['default' => 'not_sent', 'options' => ['not_sent' => 'ارسال نشده', 'waiting' => 'در انتظار', 'approved' => 'تایید شده', 'rejected' => 'رد شده', 'canceled' => 'ابطال']]],
                'notes' => $notes,
            ],
            'purchase' => [
                'party_id' => $party('تأمین‌کننده', 'supplier'),
                'document_date' => ['date', 'تاریخ', $today],
                'doc_type' => ['choice', 'نوع سند', ['required' => true, 'default' => 'purchase_invoice_goods', 'options' => [
                    'purchase_preinvoice_goods' => 'پیش‌فاکتور خرید کالا',
                    'purchase_contract_goods' => 'قرارداد خرید کالا',
                    'purchase_order_goods' => 'سفارش خرید کالا',
                    'purchase_invoice_goods' => 'فاکتور خرید کالا',
                    'purchase_return_goods' => 'برگشت از خرید کالا',
                    'purchase_preinvoice_service' => 'پیش‌فاکتور خرید خدمات',
                    'purchase_contract_service' => 'قرارداد خرید خدمات',
                    'purchase_order_service' => 'سفارش خرید خدمات',
                    'purchase_invoice_service' => 'فاکتور خرید خدمات',
                    'purchase_return_service' => 'برگشت از خرید خدمات',
                ]]],
                'warehouse_id' => ['ref', 'انبار', ['table' => 'acc_warehouses']],
                'cost_center_id' => ['ref', 'مرکز هزینه', ['table' => 'acc_cost_centers']],
                'project_id' => ['ref', 'پروژه', ['table' => 'acc_projects']],
                'taxpayer_status' => ['choice', 'وضعیت مودیان', ['default' => 'not_sent', 'options' => ['not_sent' => 'ارسال نشده', 'approved' => 'تایید شده', 'rejected' => 'رد شده', 'canceled' => 'ابطال', 'waiting' => 'در انتظار واکنش']]],
                'notes' => $notes,
            ],
            'voucher' => [
                'voucher_no' => ['text', 'شماره سند', ['help' => 'خالی = خودکار']],
                'voucher_date' => ['date', 'تاریخ', $today],
                'voucher_type' => ['choice', 'نوع', ['options' => ['general' => 'عمومی', 'opening' => 'افتتاحیه', 'closing' => 'اختتامیه', 'adjustment' => 'اصلاحی']]],
                'description' => ['textarea', 'شرح', []],
            ],
            'ar_receipt' => [
                'party_id' => $party('مشتری', 'customer'),
                'cash_account_id' => $cash,
                'payment_method' => ['choice', 'روش پرداخت', ['required' => true, 'options' => ['cash' => 'نقد', 'bank_transfer' => 'انتقال بانکی', 'pos' => 'کارتخوان']]],
                'receipt_date' => ['date', 'تاریخ', $today],
                'amount' => $amount,
                'description' => ['text', 'شرح', []],
            ],
            'ap_payment' => [
                'party_id' => $party('تأمین‌کننده', 'supplier'),
                'cash_account_id' => $cash,
                'payment_method' => ['choice', 'روش پرداخت', ['required' => true, 'options' => ['cash' => 'نقد', 'bank_transfer' => 'انتقال بانکی']]],
                'payment_date' => ['date', 'تاریخ', $today],
                'amount' => $amount,
                'description' => ['text', 'شرح', []],
            ],
            'bom' => [
                'code' => ['text', 'کد BOM', ['required' => true, 'help' => 'حروف لاتین، عدد، خط تیره']],
                'output_item_id' => ['ref', 'محصول', ['table' => 'acc_items', 'required' => true]],
                'output_qty' => ['number', 'مقدار خروجی', ['required' => true, 'default' => 1]],
                'notes' => $notes,
            ],
            'plan' => [
                'bom_id' => $bom,
                'warehouse_id' => $wh('انبار'),
                'planned_qty' => ['number', 'مقدار برنامه', ['required' => true, 'default' => 1]],
                'target_date' => ['date', 'تاریخ هدف', []],
                'notes' => $notes,
            ],
            'industrial_bom' => [
                'code' => ['text', 'کد BOM صنعتی', ['required' => true, 'help' => 'جدا از فرمول ساخت manufacturing']],
                'name' => ['text', 'نام فرمول صنعتی', ['required' => true]],
                'product_item_id' => ['ref', 'محصول', ['table' => 'acc_items', 'required' => true]],
                'version_no' => ['text', 'نسخه', []],
                'output_qty' => ['number', 'مقدار خروجی', ['required' => true, 'default' => 1]],
            ],
            'industrial_order' => [
                'order_no' => ['text', 'شماره دستور صنعتی', ['required' => true]],
                'product_item_id' => ['ref', 'محصول', ['table' => 'acc_items', 'required' => true]],
                'bom_id' => ['ref', 'BOM صنعتی', ['table' => 'acc_boms']],
                'planned_qty' => ['number', 'مقدار برنامه', ['default' => 0]],
                'actual_qty' => ['number', 'مقدار واقعی', ['default' => 0]],
                'raw_warehouse_id' => ['ref', 'انبار مواد', ['table' => 'acc_warehouses']],
                'finished_warehouse_id' => ['ref', 'انبار محصول', ['table' => 'acc_warehouses']],
                'cost_center_id' => ['ref', 'مرکز هزینه', ['table' => 'acc_cost_centers']],
                'project_id' => ['ref', 'پروژه', ['table' => 'acc_projects']],
                'start_date' => ['date', 'شروع', []],
                'end_date' => ['date', 'پایان', []],
                'status' => ['choice', 'وضعیت', ['required' => true, 'options' => ['planned' => 'برنامه‌ریزی', 'in_progress' => 'در جریان', 'completed' => 'تکمیل', 'canceled' => 'لغو']]],
                'material_cost' => ['number', 'مواد مستقیم', ['default' => 0]],
                'labor_cost' => ['number', 'دستمزد مستقیم', ['default' => 0]],
                'overhead_cost' => ['number', 'سربار', ['default' => 0]],
                'subcontract_cost' => ['number', 'پیمانکار', ['default' => 0]],
                'scrap_cost' => ['number', 'ضایعات', ['default' => 0]],
            ],
            'mf_order' => [
                'bom_id' => $bom,
                'raw_warehouse_id' => $wh('انبار مواد'),
                'fg_warehouse_id' => $wh('انبار محصول'),
                'planned_qty' => ['number', 'مقدار برنامه', ['required' => true, 'default' => 1]],
                'order_no' => ['text', 'شماره سفارش', ['help' => 'خالی = خودکار']],
                'notes' => $notes,
            ],
            'trade_case' => [
                'purchase_doc_id' => ['ref', 'سند خرید', ['table' => 'acc_purchase_docs', 'required' => true, 'filter' => "doc_type IN ('purchase_order_goods','purchase_invoice_goods') AND workflow_status<>'void'"]],
                'incoterm' => ['choice', 'اینکوترمز', ['required' => true, 'options' => array_combine($i = ['EXW', 'FCA', 'FAS', 'FOB', 'CFR', 'CIF', 'CPT', 'CIP', 'DAP', 'DPU', 'DDP'], $i)]],
                'currency_code' => ['text', 'ارز', ['required' => true, 'default' => 'IRR']],
                'fx_rate_to_irr' => ['number', 'نرخ تبدیل به ریال', ['help' => 'برای ارز غیرریالی الزامی است']],
                'proforma_no' => ['text', 'شماره پیش‌فاکتور', []],
                'proforma_date' => ['date', 'تاریخ پیش‌فاکتور', []],
                'origin_country' => ['text', 'کشور مبدأ', []],
                'destination_country' => ['text', 'کشور مقصد', []],
                'notes' => $notes,
            ],
            'trade_shipment' => [
                'trade_case_id' => ['ref', 'پرونده بازرگانی', ['table' => 'acc_trade_cases', 'required' => true]],
                'shipment_no' => ['text', 'شماره محموله', ['help' => 'خالی = خودکار']],
                'mode' => ['choice', 'روش حمل', ['required' => true, 'options' => ['sea' => 'دریایی', 'air' => 'هوایی', 'road' => 'جاده‌ای', 'rail' => 'ریلی', 'courier' => 'پیک']]],
                'carrier' => ['text', 'حامل', []],
                'forwarder' => ['text', 'فورواردر', []],
                'tracking_no' => ['text', 'کد رهگیری', []],
                'origin_location' => ['text', 'مبدأ', []],
                'destination_location' => ['text', 'مقصد', []],
                'etd' => ['date', 'ETD', []],
                'eta' => ['date', 'ETA', []],
                'ata' => ['date', 'ATA', []],
                'status' => ['choice', 'وضعیت', ['required' => true, 'options' => ['planned' => 'برنامه‌ریزی', 'booked' => 'رزرو', 'in_transit' => 'در مسیر', 'arrived' => 'رسیده', 'customs' => 'گمرک', 'cleared' => 'ترخیص‌شده', 'delivered' => 'تحویل', 'canceled' => 'لغو']]],
                'package_count' => ['int', 'تعداد بسته', ['default' => 0]],
                'gross_weight_kg' => ['number', 'وزن ناخالص (کیلوگرم)', ['default' => 0]],
                'notes' => $notes,
            ],
            'trade_cost' => [
                'trade_case_id' => ['ref', 'پرونده بازرگانی', ['table' => 'acc_trade_cases', 'required' => true]],
                'shipment_id' => ['ref', 'محموله', ['table' => 'acc_trade_shipments']],
                'cost_type' => ['choice', 'نوع هزینه', ['required' => true, 'options' => ['freight' => 'حمل', 'insurance' => 'بیمه', 'customs_duty' => 'حقوق گمرکی', 'import_tax' => 'مالیات واردات', 'brokerage' => 'ترخیص', 'handling' => 'جابه‌جایی', 'storage' => 'انبارداری', 'inspection' => 'بازرسی', 'bank_fee' => 'کارمزد بانکی', 'other' => 'سایر']]],
                'basis' => ['choice', 'مبنا', ['required' => true, 'options' => ['estimated' => 'برآوردی', 'actual' => 'واقعی']]],
                'amount' => $amount,
                'currency_code' => ['text', 'ارز', ['required' => true, 'default' => 'IRR']],
                'fx_rate_to_irr' => ['number', 'نرخ تبدیل به ریال', ['help' => 'نرخ را کاربر وارد می‌کند؛ برای ریال ۱ است']],
                'reference_no' => ['text', 'مرجع', []],
                'notes' => $notes,
            ],
            'trade_milestone' => [
                'trade_case_id' => ['ref', 'پرونده بازرگانی', ['table' => 'acc_trade_cases', 'required' => true]],
                'shipment_id' => ['ref', 'محموله', ['table' => 'acc_trade_shipments']],
                'milestone_type' => ['choice', 'نوع نقطه عطف', ['required' => true, 'options' => ['booking' => 'رزرو', 'departed' => 'حرکت', 'arrived' => 'ورود', 'customs_entry' => 'ورود گمرکی', 'customs_assessment' => 'ارزیابی گمرک', 'customs_paid' => 'پرداخت گمرک', 'customs_release' => 'ترخیص گمرک', 'warehouse_received' => 'رسید انبار']]],
                'planned_date' => ['date', 'تاریخ برنامه', []],
                'actual_date' => ['date', 'تاریخ واقعی', []],
                'reference_no' => ['text', 'مرجع', []],
                'notes' => $notes,
            ],
            'workflow' => [
                'code' => ['text', 'کد', ['required' => true, 'help' => 'حروف لاتین، عدد، خط تیره']],
                'title' => ['text', 'عنوان', ['required' => true]],
                'category' => ['text', 'دسته', ['default' => 'other', 'help' => 'حروف کوچک لاتین']],
                'template_key' => ['choice', 'قالب', ['options' => array_map(fn ($t) => $t[0], \WorkflowDomain::templates())]],
                'description' => ['textarea', 'توضیحات', []],
            ],
            'crm_opportunity' => [
                'party_id' => $party('طرف حساب'),
                'title' => ['text', 'عنوان', ['required' => true]],
                'stage' => ['choice', 'مرحله', ['required' => true, 'options' => self::crmStages()]],
                'amount_irr' => ['number', 'مبلغ (ریال)', ['default' => 0]],
                'probability' => ['int', 'احتمال (%)', ['default' => 10]],
                'expected_close_date' => ['date', 'تاریخ پیش‌بینی', []],
                'notes' => $notes,
            ],
            'crm_activity' => [
                'party_id' => $party('طرف حساب'),
                'activity_type' => ['choice', 'نوع', ['required' => true, 'options' => ['call' => 'تماس', 'meeting' => 'جلسه', 'email' => 'ایمیل', 'message' => 'پیام', 'task' => 'وظیفه', 'note' => 'یادداشت']]],
                'subject' => ['text', 'موضوع', ['required' => true]],
                'activity_date' => ['date', 'تاریخ', $today],
                'due_date' => ['date', 'سررسید', []],
                'notes' => $notes,
            ],
            'crm_contact' => [
                'party_id' => $party('طرف حساب'),
                'full_name' => ['text', 'نام', ['required' => true]],
                'job_title' => ['text', 'سمت', []],
                'mobile' => ['text', 'موبایل', []],
                'phone' => ['text', 'تلفن', []],
                'email' => ['text', 'ایمیل', []],
                'notes' => $notes,
            ],
            'master_proposal' => [
                'entity' => ['choice', 'نوع', ['required' => true, 'options' => ['customer' => 'مشتری', 'supplier' => 'تأمین‌کننده', 'product' => 'کالا']]],
                'name' => ['text', 'نام', ['required' => true]],
                'code' => ['text', 'کد', ['help' => 'برای کالا الزامی است']],
                'mobile' => ['text', 'موبایل', []],
                'note' => ['textarea', 'یادداشت', []],
            ],
            default => [],
        };
    }

    private static function profileSpec(): array
    {
        $text = fn (string $label, int $max = 190) => ['text', $label, ['max' => $max]];

        return [
            'trade_name' => $text('نام تجاری'),
            'activity_type' => ['choice', 'نوع فعالیت', ['options' => ['خدماتی' => 'خدماتی', 'بازرگانی' => 'بازرگانی', 'تولیدی' => 'تولیدی', 'پیمانکاری' => 'پیمانکاری']]],
            'tax_office_code' => $text('کد اداره مالیاتی', 80),
            'tax_office_name' => $text('نام اداره مالیاتی'),
            'tax_case_class' => $text('کلاسه پرونده', 120),
            'business_license_no' => $text('شماره پروانه کسب', 120),
            'business_license_date' => ['date', 'تاریخ پروانه کسب', []],
            'fax' => $text('فکس', 80),
            'mobile' => $text('موبایل', 120),
            'email' => $text('ایمیل', 190),
            'messenger' => $text('پیام‌رسان', 500),
        ];
    }

    public static function crmStages(): array
    {
        return ['qualification' => 'ارزیابی', 'proposal' => 'پیشنهاد', 'negotiation' => 'مذاکره', 'won' => 'موفق', 'lost' => 'ناموفق'];
    }
}
