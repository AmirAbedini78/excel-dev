<?php
/**
 * AiBridgeFacade allowlist / catalog self-test — no DB, no HTTP.
 */
require __DIR__ . '/../app/Core/AiToolRegistry.php';
require __DIR__ . '/../app/Core/MasterDataDomain.php';
require __DIR__ . '/../app/Core/AiHostApiEngine.php';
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
ab_assert(in_array('party_ledger', AiBridgeFacade::ALLOWED_READ_TOOLS, true), 'party_ledger allowlisted');
ab_assert(in_array('document_analytics', AiBridgeFacade::ALLOWED_READ_TOOLS, true), 'document_analytics allowlisted');
ab_assert(!in_array('propose_master_data_operation', AiBridgeFacade::ALLOWED_READ_TOOLS, true), 'propose master data NOT allowlisted');
ab_assert(!in_array('create_voucher_draft', AiBridgeFacade::ALLOWED_READ_TOOLS, true), 'voucher draft NOT allowlisted');
ab_assert(!in_array('create_warehouse_receipt', AiBridgeFacade::ALLOWED_READ_TOOLS, true), 'warehouse receipt NOT allowlisted');

$writeTools = AiBridgeFacade::writeTools();
ab_assert($writeTools !== [], 'registry exposes write/proposal tools');
foreach ($writeTools as $writeTool) {
    ab_assert(!in_array($writeTool, AiBridgeFacade::ALLOWED_READ_TOOLS, true), $writeTool.' write tool NOT on read allowlist');
}

$excludedReads = AiBridgeFacade::excludedReadTools();
ab_assert(count($excludedReads) === 28, 'declared cut keeps 28 remaining registry reads off the allowlist');
foreach ($excludedReads as $excluded) {
    ab_assert(!in_array($excluded, AiBridgeFacade::ALLOWED_READ_TOOLS, true), $excluded.' remaining read NOT allowlisted');
}
ab_assert(in_array('recent_purchases', $excludedReads, true), 'recent_purchases stays on declared cut');
ab_assert(in_array('sales_margin_summary', $excludedReads, true), 'sales_margin_summary stays on declared cut');
ab_assert(in_array('erp_report_export', $excludedReads, true), 'erp_report_export stays on declared cut');
ab_assert(in_array('manufacturing_bom_read', $excludedReads, true), 'manufacturing_bom_read stays on declared cut');

$names = [];
foreach (AiToolRegistry::descriptors() as $d) {
    if (($d['mode'] ?? '') === 'read' && in_array($d['name'], AiBridgeFacade::ALLOWED_READ_TOOLS, true)) {
        $names[] = $d['name'];
    }
}
ab_assert(count($names) === count(AiBridgeFacade::ALLOWED_READ_TOOLS), 'every allowlisted name is a registry read');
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
ab_assert(($payload['read_cut']['declared'] ?? false) === true, 'catalog payload declares the read cut');
ab_assert(($payload['read_cut']['write_tools_on_read_allowlist'] ?? true) === false, 'catalog payload keeps writes off the read allowlist');
ab_assert(($payload['read_cut']['skills_grant_permission'] ?? true) === false, 'skills do not grant extra permission');
ab_assert(($payload['read_cut']['excluded_read_tools'] ?? []) === $excludedReads, 'catalog payload names excluded reads');
ab_assert(preg_match('/\p{Arabic}/u', (string) ($payload['read_cut']['note'] ?? '')) === 1, 'declared cut note is Persian');

$snap = AiBridgeFacade::bridgeCapabilitySnapshot();
ab_assert(($snap['ok'] ?? false) === true, 'capability snapshot ok');
ab_assert(($snap['mutation'] ?? true) === false, 'capability snapshot read-only');
ab_assert(in_array('master_data_search', $snap['result']['bridge_read_tools'] ?? [], true), 'snapshot lists master data');
ab_assert(!in_array('create_voucher_draft', $snap['result']['bridge_read_tools'] ?? [], true), 'snapshot hides voucher writes');
foreach ($writeTools as $writeTool) {
    ab_assert(!in_array($writeTool, $snap['result']['bridge_read_tools'] ?? [], true), 'snapshot hides '.$writeTool);
}

AiHostApiEngine::setTestHooks(
    static fn(string $key, string $default = '') => $key === 'GEMINI_API_KEY' ? 'k' : '',
    static fn(array $req): array => [
        'http_code' => 200,
        'body' => json_encode([
            'candidates' => [
                ['content' => ['parts' => [['text' => 'سلام، دستیار excel2 آماده‌ست.']]]],
            ],
        ], JSON_UNESCAPED_UNICODE),
    ]
);
$host = AiBridgeFacade::hostChatReply('سلام');
ab_assert(($host['ok'] ?? false) === true, 'host chat ok');
ab_assert(($host['mutation'] ?? true) === false, 'host chat read-only');
ab_assert(($host['tool'] ?? '') === 'host_chat', 'host chat tool name');
ab_assert(str_contains((string)($host['reply'] ?? ''), 'excel2'), 'host chat answer');
AiHostApiEngine::setTestHooks(
    static fn(string $key, string $default = '') => '',
    null
);
ab_assert((AiBridgeFacade::hostChatReply('سلام')['error'] ?? '') === 'host_api_unconfigured', 'host chat without key');
AiHostApiEngine::setTestHooks(null, null);

echo "AIBRIDGE FACADE TEST: PASS\n";
exit(0);
