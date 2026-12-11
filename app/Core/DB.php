<?php

namespace ExcelDev {

use PDO;
use RuntimeException;

class DB
{
    private static ?PDO $pdo = null;

    public static function connect(array $cfg): PDO
    {
        if (self::$pdo) return self::$pdo;
        $charset = $cfg['charset'] ?? 'utf8mb4';
        $dsn = "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['database']};charset={$charset}";
        self::$pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        self::$pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        return self::$pdo;
    }

    public static function pdo(): PDO
    {
        if (!self::$pdo) throw new RuntimeException('DB is not connected.');
        return self::$pdo;
    }

    /**
     * Fixture tests only. Production boot uses connect().
     */
    public static function replaceForTests(PDO $pdo): void
    {
        self::$pdo = $pdo;
    }
}
}

namespace {
    require_once __DIR__.'/SymbolGuard.php';
    if (!exceldev_global_class_reserved('DB')) {
        class_alias(\ExcelDev\DB::class, 'DB');
    }
}
