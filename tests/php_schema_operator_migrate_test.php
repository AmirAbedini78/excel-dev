<?php
/**
 * R02 / ED-PLT-003: request boot must not migrate; operator CLI runs the full gate twice.
 * Uses a disposable database. Never writes live exceldev_sor fixture rows.
 */
declare(strict_types=1);

$root = dirname(__DIR__);

function som_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function som_check(bool $ok, string $msg): void
{
    if (! $ok) {
        som_fail($msg);
    }
}

function som_php_flags(): string
{
    if (PHP_OS_FAMILY !== 'Windows') {
        return '';
    }
    if (extension_loaded('pdo_mysql') && php_ini_loaded_file()) {
        return '';
    }
    $dir = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'ext';
    if (! is_dir($dir)) {
        return '';
    }
    $flags = ' -d extension_dir='.escapeshellarg($dir);
    foreach (['pdo_mysql', 'mbstring', 'openssl', 'curl', 'fileinfo'] as $ext) {
        if (! extension_loaded($ext) && is_file($dir.DIRECTORY_SEPARATOR.'php_'.$ext.'.dll')) {
            $flags .= ' -d extension='.$ext;
        } elseif (extension_loaded($ext)) {
            $flags .= ' -d extension='.$ext;
        }
    }

    return $flags;
}

function som_fixture_admin(): PDO
{
    $host = getenv('SHELL_FIXTURE_HOST') ?: (PHP_OS_FAMILY === 'Windows' ? '127.0.0.1' : 'exceldev_spec_fixture');
    $port = getenv('SHELL_FIXTURE_PORT') ?: (PHP_OS_FAMILY === 'Windows' ? '3319' : '3306');
    if ($host === '127.0.0.1' && PHP_OS_FAMILY !== 'Windows' && ! getenv('SHELL_FIXTURE_HOST')) {
        $host = 'exceldev_spec_fixture';
        $port = '3306';
    }

    return new PDO(
        'mysql:host='.$host.';port='.$port.';charset=utf8mb4',
        getenv('SHELL_FIXTURE_ROOT_USER') ?: 'root',
        getenv('SHELL_FIXTURE_ROOT_PASS') ?: 'fixture_only',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 8]
    );
}

function som_table_count(PDO $pdo, string $db): int
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=?');
    $st->execute([$db]);

    return (int) $st->fetchColumn();
}

function som_has_table(PDO $pdo, string $db, string $table): bool
{
    $st = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=? AND table_name=?');
    $st->execute([$db, $table]);

    return (int) $st->fetchColumn() === 1;
}

$mode = $argv[1] ?? 'all';

if ($mode === 'all') {
    $bootstrapSrc = (string) file_get_contents($root.'/app/bootstrap.php');
    $kernelSrc = (string) file_get_contents($root.'/app/Core/InProcessKernel.php');
    $migrateSrc = (string) file_get_contents($root.'/migrate_v2.php');
    $cliSrc = (string) file_get_contents($root.'/scripts/schema_operator_migrate.php');
    $gateSrc = (string) file_get_contents($root.'/app/Core/SchemaGate.php');
    $runbook = (string) file_get_contents($root.'/docs/ai/audit/10-SCHEMA-MIGRATE-RUNBOOK.md');
    som_check($bootstrapSrc !== '' && $kernelSrc !== '' && $gateSrc !== '', 'source missing');

    som_check(! str_contains($bootstrapSrc, 'Schema::migrate'), 'bootstrap.php still calls Schema::migrate');
    som_check(! str_contains($bootstrapSrc, 'EnterpriseDomain::migrate'), 'bootstrap.php still calls domain migrate');
    som_check(! str_contains($bootstrapSrc, 'AccountingSchema::migrate'), 'bootstrap.php still calls AccountingSchema::migrate');
    som_check(str_contains($bootstrapSrc, 'SchemaGate::assertReadyForBoot'), 'bootstrap.php does not fail closed on unready schema');

    $bootStart = (int) strpos($kernelSrc, 'function boot(');
    $bootEnd = (int) strpos($kernelSrc, 'function allowFixtureSeed');
    som_check($bootStart > 0 && $bootEnd > $bootStart, 'kernel boot bounds missing');
    $boot = substr($kernelSrc, $bootStart, $bootEnd - $bootStart);
    som_check(! str_contains($boot, 'Schema::migrate'), 'InProcessKernel::boot still calls Schema::migrate');
    som_check(! str_contains($boot, 'EnterpriseDomain::migrate'), 'InProcessKernel::boot still calls domain migrate');
    som_check(! str_contains($boot, 'AccountingSchema::migrate'), 'InProcessKernel::boot still calls AccountingSchema::migrate');
    som_check(! str_contains($boot, 'ensureSchema(pdo())'), 'InProcessKernel::boot still creates shell schema');
    som_check(str_contains($boot, "SchemaGate::assertReadyForBoot('kernel')"), 'kernel boot does not fail closed');
    som_check(str_contains($boot, 'assertShellReadyForKernel'), 'kernel boot does not require shell tables');

    som_check(str_contains($migrateSrc, 'SchemaGate::runFullMigrate'), 'migrate_v2.php does not call the full operator migrator');
    som_check(str_contains($migrateSrc, 'Auth::require()'), 'migrate_v2.php no longer requires auth');
    som_check(! str_contains($migrateSrc, 'Schema::migrate(pdo())'), 'migrate_v2.php still runs incomplete Schema::migrate only');
    som_check(str_contains($cliSrc, 'SchemaGate::runFullMigrate'), 'operator CLI does not call the full gate');
    som_check(str_contains($gateSrc, 'rc1_run_cumulative_migrate'), 'SchemaGate does not reuse the RC1 cumulative migrator');
    som_check(str_contains($runbook, 'php scripts/schema_operator_migrate.php'), 'runbook missing operator command');
    som_check(str_contains($runbook, 'phpMyAdmin'), 'runbook must say phpMyAdmin is not the path');
    som_check(str_contains($runbook, 'schema_not_ready') || str_contains($runbook, 'schema / کد'), 'runbook must mention fail-closed schema');
    som_check(str_contains($runbook, '۸۰۸۸') || str_contains($runbook, '8088'), 'runbook must say 8088 is not the daily migrate UI');

    $liveCfg = is_file($root.'/app/config.php') ? require $root.'/app/config.php' : [];
    $liveDb = (string) ($liveCfg['db']['database'] ?? '');
    som_check($liveDb === 'exceldev_sor' || $liveDb === '', 'unexpected live database name '.$liveDb);

    $admin = som_fixture_admin();
    $dbName = 'exceldev_r02_schema_'.bin2hex(random_bytes(3));
    som_check($dbName !== 'exceldev_sor', 'disposable name collided with live db');
    $admin->exec('CREATE DATABASE `'.$dbName.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $drop = static function () use ($admin, $dbName): void {
        try {
            $admin->exec('DROP DATABASE IF EXISTS `'.$dbName.'`');
        } catch (Throwable) {
        }
    };
    register_shutdown_function($drop);

    try {
        $host = getenv('SHELL_FIXTURE_HOST') ?: (PHP_OS_FAMILY === 'Windows' ? '127.0.0.1' : 'exceldev_spec_fixture');
        $port = (int) (getenv('SHELL_FIXTURE_PORT') ?: (PHP_OS_FAMILY === 'Windows' ? '3319' : '3306'));
        if ($host === '127.0.0.1' && PHP_OS_FAMILY !== 'Windows' && ! getenv('SHELL_FIXTURE_HOST')) {
            $host = 'exceldev_spec_fixture';
            $port = 3306;
        }
        $user = getenv('SHELL_FIXTURE_ROOT_USER') ?: 'root';
        $pass = getenv('SHELL_FIXTURE_ROOT_PASS') ?: 'fixture_only';

        $cfg = [
            'app_name' => 'R02 disposable',
            'base_url' => 'http://127.0.0.1',
            'timezone' => 'Asia/Tehran',
            'app_key' => 'r02-disposable-schema-gate-key-not-for-prod',
            'db' => [
                'host' => $host,
                'port' => $port,
                'database' => $dbName,
                'username' => $user,
                'password' => $pass,
                'charset' => 'utf8mb4',
            ],
        ];
        $tmpCfg = sys_get_temp_dir().DIRECTORY_SEPARATOR.$dbName.'_config.php';
        file_put_contents($tmpCfg, "<?php\nreturn ".var_export($cfg, true).";\n");

        $empty = new PDO(
            'mysql:host='.$host.';port='.$port.';dbname='.$dbName.';charset=utf8mb4',
            $user,
            $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        som_check(som_table_count($empty, $dbName) === 0, 'disposable db was not empty');

        $php = escapeshellarg(PHP_BINARY).som_php_flags();
        $child = $php.' '.escapeshellarg(__FILE__);

        putenv('EXCELDEV_CONFIG_PATH='.$tmpCfg);
        putenv('EXCELDEV_DB_DATABASE='.$dbName);
        $_ENV['EXCELDEV_CONFIG_PATH'] = $tmpCfg;
        $_ENV['EXCELDEV_DB_DATABASE'] = $dbName;

        passthru($child.' kernel-unready', $kernelCode);
        som_check($kernelCode === 0, 'kernel boot on empty db did not fail closed');
        som_check(som_table_count($empty, $dbName) === 0, 'kernel boot created tables on empty db');
        som_check(! som_has_table($empty, $dbName, 'acc_parties'), 'kernel boot created acc_parties');
        som_check(! som_has_table($empty, $dbName, 'shell_actor_bindings'), 'kernel boot created shell tables');

        passthru($child.' bootstrap-unready', $bootCode);
        som_check($bootCode !== 0, 'bootstrap on empty db succeeded');
        som_check(som_table_count($empty, $dbName) === 0, 'bootstrap created tables on empty db');
        som_check(! som_has_table($empty, $dbName, 'users'), 'bootstrap created users table');

        $migrateCmd = $php.' '.escapeshellarg($root.'/scripts/schema_operator_migrate.php')
            .' --database='.escapeshellarg($dbName);
        $envPrefix = '';
        if (PHP_OS_FAMILY === 'Windows') {
            $envPrefix = 'set EXCELDEV_CONFIG_PATH='.$tmpCfg
                .'&& set EXCELDEV_DB_DATABASE='.$dbName.'&& ';
        } else {
            $envPrefix = 'EXCELDEV_CONFIG_PATH='.escapeshellarg($tmpCfg)
                .' EXCELDEV_DB_DATABASE='.escapeshellarg($dbName).' ';
        }

        exec($envPrefix.$migrateCmd, $out1, $mig1);
        som_check($mig1 === 0, 'first operator migrate failed: '.implode("\n", $out1));
        $json1 = json_decode(implode("\n", $out1), true);
        som_check(is_array($json1) && ! empty($json1['ok']), 'first migrate json not ok');
        som_check(! empty($json1['schema_ready']), 'first migrate did not mark schema ready');
        $tablesAfterFirst = som_table_count($empty, $dbName);
        som_check($tablesAfterFirst > 20, 'full gate created too few tables: '.$tablesAfterFirst);
        som_check(som_has_table($empty, $dbName, 'acc_parties'), 'acc_parties missing after migrate');
        som_check(som_has_table($empty, $dbName, 'erp_p2p_vendor_bills'), 'P2P table missing after migrate');
        som_check(som_has_table($empty, $dbName, 'shell_actor_bindings'), 'shell_actor_bindings missing after migrate');
        som_check(som_has_table($empty, $dbName, 'shell_form_writes'), 'shell_form_writes missing after migrate');

        $partyCount1 = som_has_table($empty, $dbName, 'acc_parties')
            ? (int) $empty->query('SELECT COUNT(*) FROM acc_parties')->fetchColumn()
            : 0;
        som_check($partyCount1 === 0, 'operator migrate wrote party fixture rows');

        $out2 = [];
        exec($envPrefix.$migrateCmd, $out2, $mig2);
        som_check($mig2 === 0, 'second operator migrate failed: '.implode("\n", $out2));
        $json2 = json_decode(implode("\n", $out2), true);
        som_check(is_array($json2) && ! empty($json2['ok']) && ! empty($json2['schema_ready']), 'second migrate not ok');
        $tablesAfterSecond = som_table_count($empty, $dbName);
        som_check($tablesAfterSecond === $tablesAfterFirst, 'second migrate changed table count '.$tablesAfterFirst.' -> '.$tablesAfterSecond);
        $partyCount2 = (int) $empty->query('SELECT COUNT(*) FROM acc_parties')->fetchColumn();
        som_check($partyCount2 === $partyCount1, 'second migrate wrote party rows');

        passthru($child.' kernel-ready', $readyCode);
        som_check($readyCode === 0, 'kernel boot failed after operator migrate');

        if (is_file($root.'/app/config.php')) {
            $live = require $root.'/app/config.php';
            $liveHost = (string) ($live['db']['host'] ?? '');
            $livePort = (string) ($live['db']['port'] ?? '3306');
            if (PHP_OS_FAMILY === 'Windows' && ! filter_var($liveHost, FILTER_VALIDATE_IP) && $liveHost !== 'localhost') {
                $liveHost = '127.0.0.1';
                $livePort = '3308';
            }
            try {
                $livePdo = new PDO(
                    'mysql:host='.$liveHost.';port='.$livePort.';dbname=exceldev_sor;charset=utf8mb4',
                    (string) $live['db']['username'],
                    (string) $live['db']['password'],
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
                );
                som_check((int) $livePdo->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn() === 1, 'live C-100 fixture missing or duplicated');
                som_check((int) $livePdo->query("SELECT COUNT(*) FROM acc_parties WHERE code='S-200'")->fetchColumn() === 1, 'live S-200 fixture missing or duplicated');
            } catch (Throwable $e) {
                fwrite(STDOUT, "NOTE: live exceldev_sor fixture check skipped: ".$e->getMessage()."\n");
            }
        }

        @unlink($tmpCfg);
        $empty = null;
        echo "SCHEMA OPERATOR MIGRATE TEST: PASS\n";
    } finally {
        $empty = null;
        $drop();
        $left = (int) $admin->query("SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name=".$admin->quote($dbName))->fetchColumn();
        som_check($left === 0, 'disposable database was not dropped');
        echo "SCHEMA OPERATOR MIGRATE DISPOSABLE DB DROPPED: {$dbName}\n";
    }
    exit(0);
}

$cfgPath = getenv('EXCELDEV_CONFIG_PATH') ?: '';
som_check($cfgPath !== '' && is_file($cfgPath), 'child config missing');
putenv('EXCELDEV_CONFIG_PATH='.$cfgPath);

if ($mode === 'kernel-unready') {
    require_once $root.'/app/Core/InProcessKernel.php';
    try {
        InProcessKernel::boot($root);
        som_fail('kernel boot did not fail closed');
    } catch (Throwable $e) {
        som_check($e->getMessage() === 'schema_not_ready', 'kernel fail-closed code: '.$e->getMessage());
        echo "SCHEMA OPERATOR KERNEL UNREADY: PASS\n";
        exit(0);
    }
}

if ($mode === 'kernel-ready') {
    require_once $root.'/app/Core/InProcessKernel.php';
    InProcessKernel::boot($root);
    som_check(InProcessKernel::booted(), 'kernel did not boot after migrate');
    echo "SCHEMA OPERATOR KERNEL READY: PASS\n";
    exit(0);
}

if ($mode === 'bootstrap-unready') {
    $_SERVER['SCRIPT_NAME'] = 'index.php';
    require $root.'/app/bootstrap.php';
    som_fail('bootstrap did not fail closed');
}

som_fail('unknown mode '.$mode);
