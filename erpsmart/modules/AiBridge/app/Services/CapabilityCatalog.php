<?php

namespace Modules\AiBridge\Services;

/**
 * Curated read-only capability map for Builder / shell consumption.
 * Mirrors excel-dev AiBridgeFacade::ALLOWED_READ_TOOLS (keep docs in sync).
 */
class CapabilityCatalog
{
    public const CONTRACT_VERSION = 'aibridge-read-v1';

    /**
     * @return list<array{name:string,mode:string,risk:string,builder_surface:string,description:string,sor_owner:string}>
     */
    public function tools(): array
    {
        $allowed = config('aibridge.allowed_read_tools', []);

        $catalog = [
            [
                'name' => 'copilot_capabilities',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.aibridge_status',
                'description' => 'فهرست مهارت‌های دستیار، بدون تغییر داده.',
                'sor_owner' => 'AiCapabilityRegistry',
            ],
            [
                'name' => 'company_snapshot',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.aibridge_status',
                'description' => 'خلاصه تعداد اسناد، فروش، خرید و مانده‌های شرکت.',
                'sor_owner' => 'AiToolRegistry',
            ],
            [
                'name' => 'master_data_search',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.master_data_lookup',
                'description' => 'جستجوی مشتری، تأمین‌کننده یا کالا.',
                'sor_owner' => 'MasterDataDomain',
            ],
            [
                'name' => 'search_parties',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.master_data_lookup',
                'description' => 'جستجوی طرف‌حساب با نام، کد، شناسه یا موبایل.',
                'sor_owner' => 'AiToolRegistry',
            ],
            [
                'name' => 'trial_balance',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.trial_balance_read',
                'description' => 'تراز آزمایشی شرکت فعال. از این‌جا سند ثبت نمی‌شود.',
                'sor_owner' => 'AiToolRegistry',
            ],
            [
                'name' => 'search_items',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.master_data_lookup',
                'description' => 'جستجوی کالا یا خدمت با نام، کد یا بارکد.',
                'sor_owner' => 'AiToolRegistry',
            ],
            [
                'name' => 'recent_sales',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.sales_read',
                'description' => 'آخرین صورتحساب‌های فروش؛ فقط خواندن.',
                'sor_owner' => 'AiToolRegistry',
            ],
            [
                'name' => 'document_analytics',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.sales_read',
                'description' => 'تحلیل قطعی ماه یا بازه جلالی فروش/خرید؛ تاریخ نمایش جلالی است.',
                'sor_owner' => 'AiToolRegistry',
            ],
            [
                'name' => 'inventory_position',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.inventory_read',
                'description' => 'موجودی کالا: موجود، رزرو، قابل‌فروش و ورودی مورد انتظار.',
                'sor_owner' => 'InventoryDomain',
            ],
            [
                'name' => 'search_warehouses',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.inventory_read',
                'description' => 'فهرست انبارهای فعال شرکت.',
                'sor_owner' => 'InventoryDomain',
            ],
            [
                'name' => 'search_cash_accounts',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.treasury_read',
                'description' => 'حساب‌های بانک، صندوق و کارتخوان.',
                'sor_owner' => 'AiToolRegistry',
            ],
            [
                'name' => 'check_analytics',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.treasury_read',
                'description' => 'چک‌های دریافتنی و پرداختنی.',
                'sor_owner' => 'AiToolRegistry',
            ],
            [
                'name' => 'party_ledger',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.trial_balance_read',
                'description' => 'گردش و مانده یک طرف‌حساب. ابتدا طرف را جستجو کنید.',
                'sor_owner' => 'AiToolRegistry',
            ],
            [
                'name' => 'erp_entity_catalog',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.universal_ops_read',
                'description' => 'UniversalOps entity catalog (typed, no SQL).',
                'sor_owner' => 'AiUniversalOperations',
            ],
            [
                'name' => 'erp_entity_search',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.universal_ops_read',
                'description' => 'UniversalOps typed entity search.',
                'sor_owner' => 'AiUniversalOperations',
            ],
            [
                'name' => 'erp_entity_read',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.universal_ops_read',
                'description' => 'UniversalOps single-record read by name/code.',
                'sor_owner' => 'AiUniversalOperations',
            ],
        ];

        return array_values(array_filter(
            $catalog,
            static fn (array $row): bool => in_array($row['name'], $allowed, true)
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function readCut(): array
    {
        $gateway = app(RootAppGateway::class);
        if ($gateway->available()) {
            try {
                $gateway->kernel();
                if (class_exists('AiBridgeFacade')) {
                    return \AiBridgeFacade::readCutPayload();
                }
            } catch (\Throwable) {
            }
        }

        return [
            'declared' => true,
            'reason' => 'permission_grain_and_original_behavior',
            'note' => 'برش اعلام‌شده ابزار خواندنی: پوسته فقط ابزارهای allowlist را از هسته اجرا می‌کند. ابزار نوشتنی و پیشنهادی روی allowlist خواندن نیست.',
            'allowed_read_tools' => config('aibridge.allowed_read_tools', []),
            'excluded_read_tools' => [],
            'excluded_read_count' => 0,
            'write_tools' => [],
            'write_tools_on_read_allowlist' => false,
            'skills_grant_permission' => false,
        ];
    }

    public function payload(): array
    {
        return [
            'contract' => self::CONTRACT_VERSION,
            'module' => 'AiBridge',
            'mcp_default' => config('aibridge.mcp_default', 'off'),
            'mutations' => 'forbidden_on_bridge',
            'host_api_modes' => ['host_api', 'remote_worker', 'auto'],
            'sor_base_url_configured' => trim((string) config('aibridge.sor_base_url', '')) !== '',
            'builder_definition_slug' => config('aibridge.builder_definition_slug'),
            'master_data_entities' => ['customer', 'supplier', 'product'],
            'tools' => $this->tools(),
            'read_cut' => $this->readCut(),
            'skills_grant_permission' => false,
            'docs' => [
                'domain_mapping' => 'docs/ai/merge/13-DOMAIN-MAPPING.md',
                'host_api' => 'docs/ai/merge/04-HOST-API-ENGINE.md',
            ],
        ];
    }
}
