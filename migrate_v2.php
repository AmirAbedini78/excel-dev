<?php
/**
 * Compatibility URL for the historical migrate_v2 entry.
 * Not the daily operator path — prefer: php scripts/schema_operator_migrate.php
 * Request boot does not migrate. This URL requires auth and runs the full gate.
 */
define('EXCELDEV_OPERATOR_MIGRATE', true);
require __DIR__ . '/app/bootstrap.php';

$usersReady = false;
try {
    $usersReady = table_exists(pdo(), 'users');
} catch (Throwable $e) {
    $usersReady = false;
}
if (!$usersReady) {
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><body>';
    echo '<h1>مهاجرت از این نشانی ممکن نیست</h1>';
    echo '<p>جدول کاربران هنوز ساخته نشده است. فرمان اپراتور را اجرا کنید:</p>';
    echo '<p><code dir="ltr">php scripts/schema_operator_migrate.php</code></p>';
    echo '<p>phpMyAdmin مسیر مهاجرت نیست. پورت ۸۰۸۸ رابط مهاجرت روزانه نیست.</p>';
    echo '</body></html>';
    exit;
}

Auth::require();
try {
    $steps = SchemaGate::runFullMigrate(pdo());
    if (!SchemaGate::stepsOk($steps) || !SchemaGate::shellTablesReady(pdo())) {
        throw new RuntimeException('schema_migrate_failed');
    }
    echo '<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="assets/style.css?v=3.0"><body class="main"><section class="card"><h1>مایگریشن دیتابیس انجام شد</h1><p>دروازه کامل schema به‌صورت idempotent اجرا شد. مسیر روزانه اپراتور فرمان CLI است، نه این نشانی و نه phpMyAdmin.</p><a class="btn primary" href="index.php?page=dashboard">ورود به تقویم</a></section></body></html>';
} catch (Throwable $e) {
    http_response_code(500);
    echo '<pre style="direction:ltr;text-align:left;white-space:pre-wrap">'.htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8').'</pre>';
}
