<?php
/**
 * CLI: migrate the root application database and print one live read.
 * php tools/boot_inprocess_kernel.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root.'/app/Core/InProcessKernel.php';

try {
    InProcessKernel::boot($root);
    $ctx = InProcessKernel::ensureOperationalRows();
    $parties = InProcessKernel::readTool('search_parties', ['query' => 'سپهر']);
    $snapshot = InProcessKernel::readTool('company_snapshot', []);
    echo json_encode([
        'ok' => true,
        'context' => $ctx,
        'party_count' => is_array($parties['result'] ?? null) ? count($parties['result']) : 0,
        'party_names' => array_map(
            static fn ($row) => is_array($row) ? (string) ($row['name'] ?? '') : '',
            is_array($parties['result'] ?? null) ? $parties['result'] : []
        ),
        'snapshot_company' => is_array($snapshot['result']['company'] ?? null)
            ? (string) ($snapshot['result']['company']['name'] ?? '')
            : '',
        'mutation' => false,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage().PHP_EOL);
    exit(1);
}
