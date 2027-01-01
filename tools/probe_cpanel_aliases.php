<?php
/**
 * cPanel-style load: Laravel is absent, so historical global names must resolve
 * to the ExcelDev implementations. Does not connect to a database.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root.'/app/Core/DB.php';
require_once $root.'/app/Core/Schema.php';
require_once $root.'/app/Core/Helpers.php';
require_once $root.'/app/Core/Auth.php';

$globalDb = (new ReflectionClass('DB'))->getName();
$globalAuth = (new ReflectionClass('Auth'))->getName();
$globalSchema = (new ReflectionClass('Schema'))->getName();
$redirectFile = (string) (new ReflectionFunction('redirect'))->getFileName();
$csrfFile = (string) (new ReflectionFunction('csrf_token'))->getFileName();

$ok = $globalDb === 'ExcelDev\\DB'
    && $globalAuth === 'ExcelDev\\Auth'
    && $globalSchema === 'ExcelDev\\Schema'
    && str_contains($redirectFile, 'Helpers.php')
    && str_contains($csrfFile, 'Helpers.php')
    && function_exists('pdo')
    && function_exists('h');

echo json_encode([
    'ok' => $ok,
    'global_db' => $globalDb,
    'global_auth' => $globalAuth,
    'global_schema' => $globalSchema,
    'redirect_file' => $redirectFile,
    'csrf_file' => $csrfFile,
], JSON_UNESCAPED_SLASHES), PHP_EOL;
exit($ok ? 0 : 1);
