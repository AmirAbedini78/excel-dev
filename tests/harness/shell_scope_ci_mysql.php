<?php
/**
 * Create disposable CI databases and users. Does not deploy.
 */
declare(strict_types=1);

$host = getenv('CI_MYSQL_HOST') ?: '127.0.0.1';
$port = getenv('CI_MYSQL_PORT') ?: '3306';
$pdo = new PDO('mysql:host='.$host.';port='.$port, 'root', getenv('MYSQL_ROOT_PASSWORD') ?: 'fixture_only', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
foreach (['excel_fixture', 'exceldev_sor', 'erpsmart'] as $db) {
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `'.$db.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
}
$grants = [
    'exceldev' => 'exceldev_sor',
    'erpsmart' => 'erpsmart',
];
foreach ($grants as $user => $db) {
    foreach (['%', 'localhost', '127.0.0.1'] as $userHost) {
        $pdo->exec("CREATE USER IF NOT EXISTS ".$pdo->quote($user).'@'.$pdo->quote($userHost).' IDENTIFIED BY '.$pdo->quote($user));
        $pdo->exec('GRANT ALL PRIVILEGES ON `'.$db.'`.* TO '.$pdo->quote($user).'@'.$pdo->quote($userHost));
    }
}
$pdo->exec('FLUSH PRIVILEGES');
echo "CI MYSQL: READY\n";
