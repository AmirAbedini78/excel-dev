<?php

return [
    'name' => 'AiBridge',

    /*
    | Base URL of excel-dev SoR (no trailing slash), e.g. https://excel2.bcsrp.ir
    | Empty => Laravel endpoints still serve local catalog/status; live master-data
    | search proxies only when configured.
    */
    /*
    | Absolute path of this git repository root (the PHP application next to erpsmart/).
    | Inside the local PHP container this is the extra mount /opt/excel-dev.
    | Empty: RootAppGateway also checks /opt/excel-dev and the parent of the Laravel base path.
    */
    'root_path' => env('EXCELDEV_ROOT', ''),

    'sor_base_url' => env('EXCELDEV_SOR_BASE_URL', ''),

    /* Relative path on SoR for the read-only bridge API */
    'sor_bridge_path' => env('EXCELDEV_AIBRIDGE_PATH', '/aibridge_api.php'),

    /* Optional shared secret header for machine-to-machine calls (never commit real value) */
    'sor_bridge_token' => env('EXCELDEV_AIBRIDGE_TOKEN', ''),

    'mcp_default' => 'off',

    /* host_api | remote_worker | auto — keys stay in env, never returned by the UI */
    'engine_mode' => env('EXCELDEV_AI_ENGINE_MODE', 'auto'),

    /* Display-only worker endpoint. Empty means the worker is not configured. */
    'worker_url' => env('EXCELDEV_AI_WORKER_URL', ''),

    'allowed_read_tools' => [
        'copilot_capabilities',
        'company_snapshot',
        'master_data_search',
        'erp_entity_catalog',
        'erp_entity_search',
        'erp_entity_read',
        'search_parties',
        'search_items',
        'trial_balance',
        'recent_sales',
        'inventory_position',
        'search_warehouses',
        'search_cash_accounts',
        'check_analytics',
        'party_ledger',
        'document_analytics',
    ],

    'builder_definition_slug' => 'ai-master-data-lookup',
];
