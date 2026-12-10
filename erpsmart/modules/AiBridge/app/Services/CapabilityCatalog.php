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
                'description' => 'List Business Copilot skills (no mutation).',
                'sor_owner' => 'AiCapabilityRegistry',
            ],
            [
                'name' => 'company_snapshot',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.aibridge_status',
                'description' => 'Company summary counts and key balances (read).',
                'sor_owner' => 'AiToolRegistry',
            ],
            [
                'name' => 'master_data_search',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.master_data_lookup',
                'description' => 'Typed search of customer / supplier / product.',
                'sor_owner' => 'MasterDataDomain',
            ],
            [
                'name' => 'search_parties',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.master_data_lookup',
                'description' => 'Party search by name/code/national id/mobile.',
                'sor_owner' => 'AiToolRegistry',
            ],
            [
                'name' => 'trial_balance',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.trial_balance_read',
                'description' => 'Trial balance of the active company (read only, no posting).',
                'sor_owner' => 'AiToolRegistry',
            ],
            [
                'name' => 'search_items',
                'mode' => 'read',
                'risk' => 'low',
                'builder_surface' => 'builder.master_data_lookup',
                'description' => 'Item/service search by name/code/barcode.',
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
            'docs' => [
                'domain_mapping' => 'docs/ai/merge/13-DOMAIN-MAPPING.md',
                'host_api' => 'docs/ai/merge/04-HOST-API-ENGINE.md',
            ],
        ];
    }
}
