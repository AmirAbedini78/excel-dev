<?php
/**
 * Require the root kernel file list after Laravel-like global names exist.
 * Does not connect to a database.
 */
declare(strict_types=1);

namespace Illuminate\Support\Facades {
    class DB {}
    class Schema {}
    class Auth {}
}

namespace {
    class_alias(Illuminate\Support\Facades\DB::class, 'DB');
    class_alias(Illuminate\Support\Facades\Schema::class, 'Schema');
    class_alias(Illuminate\Support\Facades\Auth::class, 'Auth');

    function redirect(string $url = ''): string { return $url; }
    function csrf_token(): string { return 'laravel'; }
    function csrf_field(): string { return 'laravel'; }

    $root = dirname(__DIR__);
    require_once $root.'/app/Core/InProcessKernel.php';
    $src = file_get_contents($root.'/app/Core/InProcessKernel.php');
    preg_match_all("#require_once APP_ROOT\\.'(/app/Core/[^']+)'#", $src, $m);
    foreach ($m[1] as $rel) {
        require_once $root.$rel;
    }

    $globalDb = (new ReflectionClass('DB'))->getName();
    $rootDb = (new ReflectionClass(ExcelDev\DB::class))->getName();
    $globalAuth = (new ReflectionClass('Auth'))->getName();
    $rootAuth = (new ReflectionClass(ExcelDev\Auth::class))->getName();
    $globalSchema = (new ReflectionClass('Schema'))->getName();
    $rootSchema = (new ReflectionClass(ExcelDev\Schema::class))->getName();
    $redirectSource = (new ReflectionFunction('redirect'))->getFileName();

    $ok = $globalDb === 'Illuminate\\Support\\Facades\\DB'
        && $rootDb === 'ExcelDev\\DB'
        && $globalAuth === 'Illuminate\\Support\\Facades\\Auth'
        && $rootAuth === 'ExcelDev\\Auth'
        && $globalSchema === 'Illuminate\\Support\\Facades\\Schema'
        && $rootSchema === 'ExcelDev\\Schema'
        && !str_contains((string) $redirectSource, 'Helpers.php');

    echo json_encode([
        'ok' => $ok,
        'global_db' => $globalDb,
        'root_db' => $rootDb,
        'global_auth' => $globalAuth,
        'root_auth' => $rootAuth,
        'global_schema' => $globalSchema,
        'root_schema' => $rootSchema,
        'redirect_file' => $redirectSource,
        'files' => count($m[1]),
    ], JSON_UNESCAPED_SLASHES), PHP_EOL;
    exit($ok ? 0 : 1);
}
