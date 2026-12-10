<?php
/**
 * AiBridgeFacade allowlist / catalog self-test — no DB, no HTTP.
 */
require __DIR__ . '/../app/Core/AiToolRegistry.php';
require __DIR__ . '/../app/Core/MasterDataDomain.php';
require __DIR__ . '/../app/Core/AiBridgeFacade.php';

function ab_assert(bool $cond, string $msg): void
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: $msg\n");
        exit(1);
    }
}

ab_assert(AiBridgeFacade::CONTRACT_VERSION === 'aibridge-read-v1', 'contract version');
ab_assert(in_array('master_data_search', AiBridgeFacade::ALLOWED_READ_TOOLS, true), 'master_data allowlisted');
ab_assert(!in_array('propose_master_data_operation', AiBridgeFacade::ALLOWED_READ_TOOLS, true), 'propose master data NOT allowlisted');
ab_assert(!in_array('create_voucher_draft', AiBridgeFacade::ALLOWED_READ_TOOLS, true), 'voucher draft NOT allowlisted');
ab_assert(!in_array('create_warehouse_receipt', AiBridgeFacade::ALLOWED_READ_TOOLS, true), 'warehouse receipt NOT allowlisted');

$names = [];
foreach (AiToolRegistry::descriptors() as $d) {
    if (($d['mode'] ?? '') === 'read' && in_array($d['name'], AiBridgeFacade::ALLOWED_READ_TOOLS, true)) {
        $names[] = $d['name'];
    }
}
ab_assert(count($names) >= 5, 'at least 5 read descriptors resolve');
ab_assert(in_array('master_data_search', $names, true), 'master_data_search present in registry');

$entities = array_keys(MasterDataDomain::entities());
ab_assert($entities === ['customer', 'supplier', 'product'] || (
    in_array('customer', $entities, true) && in_array('supplier', $entities, true) && in_array('product', $entities, true)
), 'master data entities');

$payload = AiBridgeFacade::catalogPayload();
ab_assert(($payload['mutations'] ?? '') === 'forbidden_on_bridge', 'mutations forbidden');
ab_assert(($payload['mcp_default'] ?? '') === 'off', 'mcp off');
ab_assert(is_array($payload['tools'] ?? null) && count($payload['tools']) >= 5, 'catalog tools');
foreach ($payload['tools'] as $t) {
    ab_assert(($t['mode'] ?? '') === 'read', 'catalog tool is read: '.($t['name'] ?? '?'));
    ab_assert(in_array($t['name'], AiBridgeFacade::ALLOWED_READ_TOOLS, true), 'catalog tool allowlisted');
}

echo "AIBRIDGE FACADE TEST: PASS\n";
exit(0);
