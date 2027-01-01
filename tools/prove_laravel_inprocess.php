<?php
/**
 * Boot the ErpSmart Laravel app and read two root tools in this same process.
 * Prints company name, trial-balance row count, and the global DB class name.
 * Does not print credentials.
 */
declare(strict_types=1);

$excelRoot = dirname(__DIR__);
$laravelCandidates = [
    getenv('ERPSMART_LARAVEL') ?: '',
    $excelRoot.'/erpsmart',
    '/var/www/html',
];
$laravel = '';
foreach ($laravelCandidates as $candidate) {
    if ($candidate !== '' && is_file($candidate.'/vendor/autoload.php') && is_file($candidate.'/bootstrap/app.php')) {
        $laravel = $candidate;
        break;
    }
}
if ($laravel === '') {
    fwrite(STDERR, "laravel_autoload_missing\n");
    exit(1);
}

require $laravel.'/vendor/autoload.php';
$app = require $laravel.'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();

$gateway = $app->make(Modules\AiBridge\Services\RootAppGateway::class);
$snapshot = $gateway->read('company_snapshot', []);
$trial = $gateway->read('trial_balance', []);

$globalDb = (new ReflectionClass('DB'))->getName();
$rootDb = (new ReflectionClass(ExcelDev\DB::class))->getName();
$company = $snapshot['result']['company']['name'] ?? null;
$rows = $trial['result'] ?? [];
$rowCount = is_array($rows) ? count($rows) : -1;

$ok = ($snapshot['transport'] ?? '') === 'in-process'
    && ($trial['transport'] ?? '') === 'in-process'
    && $globalDb !== 'ExcelDev\\DB'
    && $rootDb === 'ExcelDev\\DB'
    && is_string($company)
    && $company !== ''
    && $rowCount >= 0
    && class_exists(Illuminate\Foundation\Application::class);

$out = [
    'ok' => $ok,
    'transport' => $snapshot['transport'] ?? null,
    'trial_transport' => $trial['transport'] ?? null,
    'company' => $company,
    'trial_rows' => $rowCount,
    'global_db' => $globalDb,
    'root_db' => $rootDb,
    'laravel' => class_exists(Illuminate\Foundation\Application::class),
    'mutation' => false,
];
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), PHP_EOL;
exit($ok ? 0 : 1);
