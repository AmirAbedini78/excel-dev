<?php

namespace Modules\AiBridge\Support;

use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Company-scoped labels and options for SoR foreign keys.
 * Lookups always filter by the mapped workspace and company.
 */
class SorRelations
{
    /** table => [label SQL, option filter SQL, route] */
    public const TABLES = [
        'acc_parties' => ["CONCAT_WS(' - ', NULLIF(code,''), name)", 'active=1', '/parties'],
        'acc_items' => ["CONCAT_WS(' - ', NULLIF(code,''), name)", 'active=1', '/items'],
        'acc_item_groups' => ['name', 'active=1', '/item-groups'],
        'acc_units' => ['name', 'active=1', '/acc-units'],
        'acc_cost_centers' => ["CONCAT_WS(' - ', code, name)", 'active=1', '/cost-centers'],
        'acc_projects' => ["CONCAT_WS(' - ', code, name)", 'active=1', '/acc-projects'],
        'acc_warehouses' => ["CONCAT_WS(' - ', code, name)", 'active=1', '/acc-warehouses'],
        'acc_accounts' => ["CONCAT_WS(' - ', code, name)", 'active=1 AND allow_posting=1', '/chart-accounts'],
        'acc_cash_accounts' => ['name', 'active=1', '/cash-accounts'],
        'acc_fixed_assets' => ["CONCAT_WS(' - ', asset_no, title)", '1=1', '/fixed-assets'],
        'acc_payroll_runs' => ["COALESCE(NULLIF(title,''), period_key)", '1=1', '/payroll-runs'],
        'acc_employees' => ["CONCAT_WS(' ', first_name, last_name)", 'active=1', '/employees'],
        'acc_vouchers' => ['voucher_no', '1=1', '/vouchers'],
        'acc_inventory_docs' => ['document_no', '1=1', '/inventory-docs'],
        'acc_inventory_receipts' => ['receipt_no', '1=1', '/inventory-receipts'],
        'acc_sales_docs' => ['document_no', '1=1', '/sales-docs'],
        'acc_sales_deliveries' => ['delivery_no', '1=1', '/sales-deliveries'],
        'acc_purchase_docs' => ['document_no', '1=1', '/purchase-docs'],
        'erp_p2p_vendor_bills' => ["COALESCE(NULLIF(supplier_invoice_no,''), CONCAT('#', id))", '1=1', '/vendor-bills'],
        'acc_boms' => ["CONCAT_WS(' - ', code, name)", 'active=1', '/acc-boms'],
        'erp_production_boms' => ["CONCAT(code, ' v', revision)", '1=1', '/production-boms'],
        'erp_production_plans' => ["CONCAT('#', id, ' / ', planned_qty)", '1=1', '/production-plans'],
        'erp_mf_production_orders' => ['order_no', '1=1', '/mf-production-orders'],
        'erp_mf_material_issues' => ['issue_no', '1=1', '/mf-material-issues'],
        'acc_trade_cases' => ['case_no', '1=1', '/trade-cases'],
        'acc_trade_shipments' => ['shipment_no', '1=1', '/trade-shipments'],
        'erp_workflow_cases' => ["CONCAT_WS(' - ', code, title)", '1=1', '/workflow-cases'],
        'erp_workflow_definitions' => ["CONCAT_WS(' - ', code, title)", '1=1', '/workflow-definitions'],
        'erp_employees' => ['full_name', "is_archived=0 AND status='active'", '/suite-employees'],
        'erp_project_tasks' => ['title', 'is_archived=0', '/suite-tasks'],
        'erp_pos_registers' => ['name', "is_archived=0 AND status='active'", '/suite-registers'],
        'erp_pos_carts' => ["CONCAT('سبد #', id)", "is_archived=0 AND status='draft'", '/suite-carts'],
        'erp_fixed_assets' => ['name', 'is_archived=0', '/suite-assets'],
        'erp_service_tickets' => ['subject', 'is_archived=0', '/suite-tickets'],
    ];

    public const COLUMNS = [
        'party_id' => 'acc_parties',
        'customer_id' => 'acc_parties',
        'supplier_id' => 'acc_parties',
        'item_id' => 'acc_items',
        'product_item_id' => 'acc_items',
        'material_item_id' => 'acc_items',
        'component_item_id' => 'acc_items',
        'output_item_id' => 'acc_items',
        'warehouse_id' => 'acc_warehouses',
        'source_warehouse_id' => 'acc_warehouses',
        'target_warehouse_id' => 'acc_warehouses',
        'raw_warehouse_id' => 'acc_warehouses',
        'fg_warehouse_id' => 'acc_warehouses',
        'finished_warehouse_id' => 'acc_warehouses',
        'account_id' => 'acc_accounts',
        'gl_account_id' => 'acc_accounts',
        'cash_account_id' => 'acc_cash_accounts',
        'asset_id' => 'acc_fixed_assets',
        'payroll_run_id' => 'acc_payroll_runs',
        'employee_id' => 'acc_employees',
        'voucher_id' => 'acc_vouchers',
        'inventory_doc_id' => 'acc_inventory_docs',
        'receipt_id' => 'acc_inventory_receipts',
        'sales_doc_id' => 'acc_sales_docs',
        'delivery_id' => 'acc_sales_deliveries',
        'purchase_doc_id' => 'acc_purchase_docs',
        'purchase_order_id' => 'acc_purchase_docs',
        'canonical_doc_id' => 'acc_purchase_docs',
        'bill_id' => 'erp_p2p_vendor_bills',
        'production_order_id' => 'erp_mf_production_orders',
        'issue_id' => 'erp_mf_material_issues',
        'trade_case_id' => 'acc_trade_cases',
        'shipment_id' => 'acc_trade_shipments',
        'case_id' => 'erp_workflow_cases',
        'definition_id' => 'erp_workflow_definitions',
        'cost_center_id' => 'acc_cost_centers',
        'project_id' => 'acc_projects',
    ];

    public static function targetFor(string $ownerTable, string $column): ?string
    {
        if ($column === 'bom_id') {
            return str_starts_with($ownerTable, 'acc_') ? 'acc_boms' : 'erp_production_boms';
        }
        if ($column === 'event_id') {
            return 'erp_ext_business_events';
        }
        if ($column === 'parent_id') {
            return isset(self::TABLES[$ownerTable]) ? $ownerTable : null;
        }
        if ($column === 'group_id' && $ownerTable === 'acc_items') {
            return 'acc_item_groups';
        }
        if ($column === 'base_unit_id' || $column === 'unit_id') {
            return 'acc_units';
        }

        return self::COLUMNS[$column] ?? null;
    }

    public static function definition(string $table): ?array
    {
        if (isset(self::TABLES[$table])) {
            return self::TABLES[$table];
        }
        if (str_starts_with($table, 'erp_ext_') && class_exists('EnterpriseCatalog')) {
            foreach (\EnterpriseCatalog::records() as $key => $def) {
                if ($def['table'] === $table && $table !== 'erp_ext_events') {
                    return ["CONCAT_WS(' - ', code, title)", $key === 'events' ? 'is_archived=0' : 'is_archived=0', '/ext-'.str_replace('_', '-', $key)];
                }
            }
        }

        return null;
    }

    public static function route(string $table, int $id): ?string
    {
        $def = self::definition($table);

        return $def && $id > 0 ? $def[2].'/'.$id : null;
    }

    public static function preload(string $table, array $ids): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)));
        $memo = self::memo();
        $missing = array_values(array_filter($ids, fn ($id) => ! array_key_exists($id, $memo[$table] ?? [])));
        if (! $missing) {
            return;
        }
        foreach ($missing as $id) {
            $memo[$table][$id] = null;
        }
        $query = self::query($table);
        if ($query) {
            try {
                foreach ($query->whereIn('id', $missing)->get() as $row) {
                    $memo[$table][(int) $row->id] = (string) $row->label;
                }
            } catch (Throwable) {
            }
        }
        request()->attributes->set('shell.rel.memo', ['key' => ShellCompanyScope::key(), 'rows' => $memo]);
    }

    public static function label(string $table, mixed $id): ?string
    {
        $id = (int) $id;
        if ($id < 1) {
            return null;
        }
        self::preload($table, [$id]);

        return self::memo()[$table][$id] ?? '#'.$id;
    }

    /**
     * @return list<array{value:int,label:string}>
     */
    public static function options(string $table, ?string $filter = null, int $include = 0): array
    {
        $def = self::definition($table);
        $query = self::query($table);
        if (! $def || ! $query) {
            return [];
        }
        $cacheKey = 'shell.opt.'.ShellCompanyScope::key().$table.($filter ?? '');
        $rows = request()->attributes->get($cacheKey);
        if ($rows === null) {
            try {
                $rows = $query->whereRaw($filter ?? $def[1])->orderByDesc('id')->limit(500)->get()
                    ->map(fn ($r) => ['value' => (int) $r->id, 'label' => (string) $r->label])->all();
            } catch (Throwable) {
                $rows = [];
            }
            request()->attributes->set($cacheKey, $rows);
        }
        if ($include > 0 && ! in_array($include, array_column($rows, 'value'), true)) {
            $rows[] = ['value' => $include, 'label' => self::label($table, $include)];
        }

        return $rows;
    }

    private static function query(string $table)
    {
        $def = self::definition($table);
        $scope = ShellCompanyScope::current();
        if (! $def || $scope === null) {
            return null;
        }

        return DB::connection('exceldev')->table($table)
            ->selectRaw('id, ('.$def[0].') as label')
            ->where('workspace_id', $scope['workspace_id'])
            ->where('company_id', $scope['company_id']);
    }

    private static function memo(): array
    {
        $memo = request()->attributes->get('shell.rel.memo');

        return is_array($memo) && $memo['key'] === ShellCompanyScope::key() ? $memo['rows'] : [];
    }
}
