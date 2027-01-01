<?php
/**
 * P23 disposable MySQL for RC1 shell-path tests. Does not touch exceldev_sor.
 */
declare(strict_types=1);

$dbName = getenv('P23_DB_NAME') ?: 'exceldev_p23_rc1';
if ($dbName === 'exceldev_sor') {
    fwrite(STDERR, "REFUSED: will not prepare exceldev_sor for P23\n");
    exit(3);
}
if (stripos($dbName, 'p23') === false && stripos($dbName, 'rc1') === false && stripos($dbName, 'test') === false) {
    fwrite(STDERR, "REFUSED: database name must look disposable ({$dbName})\n");
    exit(3);
}

$host = getenv('P23_MYSQL_HOST') ?: getenv('EXCELDEV_DB_HOST') ?: 'erpsmart_e_mysql';
$port = (int) (getenv('P23_MYSQL_PORT') ?: getenv('EXCELDEV_DB_PORT') ?: '3306');
$user = getenv('P23_MYSQL_ROOT_USER') ?: 'root';
$pass = getenv('P23_MYSQL_ROOT_PASSWORD') ?: 'root';

$pdo = new PDO("mysql:host={$host};port={$port}", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$pdo->exec('DROP DATABASE IF EXISTS `'.$dbName.'`');
$pdo->exec('CREATE DATABASE `'.$dbName.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

$cloneFrom = getenv('P23_CLONE_SCHEMA_FROM') ?: 'exceldev_sor';
if ($cloneFrom !== '' && $cloneFrom !== $dbName) {
    $exists = (int) $pdo->query('SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='.$pdo->quote($cloneFrom))->fetchColumn();
    if ($exists === 1) {
        $tables = $pdo->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='.$pdo->quote($cloneFrom))->fetchAll(PDO::FETCH_COLUMN);
        foreach ($tables as $table) {
            $pdo->exec('CREATE TABLE `'.$dbName.'`.`'.$table.'` LIKE `'.$cloneFrom.'`.`'.$table.'`');
        }
        echo "P23 MYSQL: cloned schema tables=".count($tables)." from {$cloneFrom}\n";
    }
}

$appUser = getenv('EXCELDEV_DB_USERNAME') ?: 'exceldev';
$appPass = getenv('EXCELDEV_DB_PASSWORD') ?: 'exceldev';
foreach (['%', 'localhost', '127.0.0.1'] as $hostSpec) {
    $pdo->exec('CREATE USER IF NOT EXISTS '.$pdo->quote($appUser).'@'.$pdo->quote($hostSpec).' IDENTIFIED BY '.$pdo->quote($appPass));
    $pdo->exec('GRANT ALL PRIVILEGES ON `'.$dbName.'`.* TO '.$pdo->quote($appUser).'@'.$pdo->quote($hostSpec));
}
$pdo->exec('FLUSH PRIVILEGES');

echo "P23 MYSQL: READY database={$dbName} host={$host}\n";