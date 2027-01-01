<?php
/**
 * Explicit operator schema migrate. CLI only.
 * Runs the full idempotent gate (RC1 cumulative + shell tables).
 * Never invoked from HTTP request boot. Does not seed operational fixtures.
 *
 *   php scripts/schema_operator_migrate.php
 *   php scripts/schema_operator_migrate.php --database=exceldev_r02_disposable
 *
 * Optional env overrides (tests / disposable):
 *   EXCELDEV_CONFIG_PATH, EXCELDEV_DB_HOST, EXCELDEV_DB_PORT,
 *   EXCELDEV_DB_DATABASE, EXCELDEV_DB_USERNAME, EXCELDEV_DB_PASSWORD
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only — refuse web SAPI\n");
    exit(2);
}

$ROOT = dirname(__DIR__);
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $ROOT);
}

require_once $ROOT.'/app/Core/DB.php';
require_once $ROOT.'/app/Core/Helpers.php';
require_once $ROOT.'/app/Core/RuntimeCache.php';
require_once $ROOT.'/app/Core/SchemaGate.php';

function schema_op_env(string $key): ?string
{
    $v = getenv($key);
    if ($v === false) {
        return null;
    }
    $v = trim((string) $v);

    return $v === '' ? null : $v;
}

$configFile = schema_op_env('EXCELDEV_CONFIG_PATH') ?: ($ROOT.'/app/config.php');
if (!is_file($configFile)) {
    fwrite(STDERR, "REFUSED: config missing ({$configFile})\n");
    exit(3);
}

/** @var array<string,mixed> $CONFIG */
$CONFIG = require $configFile;
if (!is_array($CONFIG) || !isset($CONFIG['db']) || !is_array($CONFIG['db'])) {
    fwrite(STDERR, "REFUSED: db config missing\n");
    exit(3);
}

$db = $CONFIG['db'];
foreach ([
    'host' => 'EXCELDEV_DB_HOST',
    'port' => 'EXCELDEV_DB_PORT',
    'database' => 'EXCELDEV_DB_DATABASE',
    'username' => 'EXCELDEV_DB_USERNAME',
    'password' => 'EXCELDEV_DB_PASSWORD',
] as $field => $envKey) {
    $override = schema_op_env($envKey);
    if ($override !== null) {
        $db[$field] = $field === 'port' ? (int) $override : $override;
    }
}

$args = array_slice($argv, 1);
foreach ($args as $arg) {
    if (str_starts_with($arg, '--database=')) {
        $db['database'] = substr($arg, strlen('--database='));
    }
}

$dbName = (string) ($db['database'] ?? '');
if ($dbName === '') {
    fwrite(STDERR, "REFUSED: database name empty\n");
    exit(3);
}

$cacheDir = schema_op_env('EXCELDEV_CACHE_DIR') ?: ($ROOT.'/storage/cache');

try {
    DB::connect($db);
    $pdo = pdo();
} catch (Throwable $e) {
    fwrite(STDERR, 'REFUSED: DB connect failed: '.$e->getMessage()."\n");
    exit(3);
}

$connected = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
if ($connected !== $dbName) {
    fwrite(STDERR, "REFUSED: connected database {$connected} != {$dbName}\n");
    exit(3);
}

RuntimeCache::boot($cacheDir, $db);

$before = (int) $pdo->query(
    'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='.$pdo->quote($dbName)
)->fetchColumn();

$wantTwice = in_array('--twice', $args, true);
$passCount = $wantTwice ? 2 : 1;
$passes = [];
for ($i = 1; $i <= $passCount; $i++) {
    $t0 = microtime(true);
    $steps = SchemaGate::runFullMigrate($pdo);
    $ok = SchemaGate::stepsOk($steps);
    $passes[] = [
        'pass' => $i,
        'ok' => $ok,
        'ms' => (int) ((microtime(true) - $t0) * 1000),
        'steps' => $steps,
        'tables_after' => (int) $pdo->query(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='.$pdo->quote($dbName)
        )->fetchColumn(),
        'schema_ready' => SchemaGate::isReady(),
        'shell_tables_ready' => SchemaGate::shellTablesReady($pdo),
    ];
    if (!$ok) {
        echo json_encode([
            'ok' => false,
            'database' => $dbName,
            'tables_before' => $before,
            'passes' => $passes,
            'error' => 'schema_migrate_failed',
            'hint' => SchemaGate::operatorHintFa(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)."\n";
        fwrite(STDERR, "FAIL: schema migrate pass {$i} did not complete\n");
        exit(1);
    }
}

$after = (int) $pdo->query(
    'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='.$pdo->quote($dbName)
)->fetchColumn();

$idempotent = $wantTwice
    ? (($passes[0]['ok'] ?? false)
        && ($passes[1]['ok'] ?? false)
        && (int) ($passes[0]['tables_after'] ?? -1) === (int) ($passes[1]['tables_after'] ?? -2))
    : (($passes[0]['ok'] ?? false) && SchemaGate::isReady());

echo json_encode([
    'ok' => true,
    'database' => $dbName,
    'tables_before' => $before,
    'tables_after' => $after,
    'idempotent' => $idempotent,
    'schema_ready' => SchemaGate::isReady(),
    'shell_tables_ready' => SchemaGate::shellTablesReady($pdo),
    'schema_version' => RuntimeCache::SCHEMA_VERSION,
    'passes' => $passes,
    'operator_command' => SchemaGate::OPERATOR_COMMAND,
    'request_boot_migrates' => false,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)."\n";

if (!SchemaGate::isReady() || !SchemaGate::shellTablesReady($pdo) || ($wantTwice && !$idempotent)) {
    fwrite(STDERR, "FAIL: migrate finished without a ready schema\n");
    exit(1);
}

exit(0);
