<?php
/**
 * CLI fixture: migrate the root application database.
 * Sample company/party/item/proposal rows are inserted only with --fixture-seed.
 * php tools/boot_inprocess_kernel.php --fixture-seed
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root.'/app/Core/DB.php';
require_once $root.'/app/Core/Helpers.php';
require_once $root.'/app/Core/RuntimeCache.php';
require_once $root.'/app/Core/SchemaGate.php';
require_once $root.'/app/Core/InProcessKernel.php';

try {
    if (!defined('APP_ROOT')) {
        define('APP_ROOT', $root);
    }
    $cfg = require $root.'/app/config.php';
    \ExcelDev\DB::connect($cfg['db']);
    RuntimeCache::boot($root.'/storage/cache', $cfg['db'] ?? []);
    if (!SchemaGate::isReady() || !SchemaGate::shellTablesReady(pdo())) {
        $steps = SchemaGate::runFullMigrate(pdo());
        if (!SchemaGate::stepsOk($steps) || !SchemaGate::shellTablesReady(pdo())) {
            throw new RuntimeException('schema_migrate_failed');
        }
    }
    InProcessKernel::boot($root);
    if (!in_array('--fixture-seed', $argv ?? [], true)) {
        echo json_encode([
            'ok' => true,
            'seeded' => false,
            'reason' => 'fixture_seed_requires_flag',
            'mutation' => false,
        ], JSON_UNESCAPED_UNICODE), PHP_EOL;
        exit(0);
    }
    InProcessKernel::allowFixtureSeed();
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
