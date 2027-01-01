<?php
/**
 * Migrate and seed exceldev_p23_rc1 for P23 shell RC1 TR path tests.
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
$dbName = getenv('P23_DB_NAME') ?: 'exceldev_p23_rc1';
if ($dbName === 'exceldev_sor') {
    fwrite(STDERR, "REFUSED: P23 prepare will not use exceldev_sor\n");
    exit(3);
}

$configPath = $root.'/tests/harness/p23_rc1_config.php';
putenv('EXCELDEV_CONFIG_PATH='.$configPath);
putenv('EXCELDEV_DB_DATABASE='.$dbName);

require_once $root.'/app/Core/DB.php';
require_once $root.'/app/Core/Helpers.php';
require_once $root.'/app/Core/RuntimeCache.php';
require_once $root.'/app/Core/SchemaGate.php';
$cfg = require $configPath;
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $root);
}
$cfg['db']['database'] = $dbName;
\ExcelDev\DB::connect($cfg['db']);
RuntimeCache::boot($root.'/storage/cache', $cfg['db'] ?? []);
$migrateSteps = SchemaGate::runFullMigrate(pdo());
if (!SchemaGate::stepsOk($migrateSteps) || !SchemaGate::shellTablesReady(pdo())) {
    fwrite(STDERR, "FAIL: disposable schema migrate did not complete\n");
    exit(1);
}

require_once $root.'/app/Core/InProcessKernel.php';
InProcessKernel::boot($root);
$pdo = pdo();
if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== $dbName) {
    fwrite(STDERR, "FAIL: expected database {$dbName}\n");
    exit(1);
}

$wid = (int) $pdo->query("SELECT id FROM workspaces WHERE status='active' ORDER BY id LIMIT 1")->fetchColumn();
if ($wid < 1) {
    $pdo->prepare("INSERT INTO workspaces (name, slug, status, created_at, updated_at) VALUES (?,?, 'active', NOW(), NOW())")
        ->execute(['فضای P23 RC1', 'p23-rc1']);
    $wid = (int) $pdo->lastInsertId();
}

InProcessKernel::allowFixtureSeed();
$seeded = InProcessKernel::ensureOperationalRows();
$wid = (int) $seeded['workspace_id'];
$cid = (int) $seeded['company_id'];

$pdo->prepare("INSERT INTO acc_warehouses (workspace_id,company_id,code,name,warehouse_type,active,created_at,updated_at)
    SELECT ?, ?, 'WH-1', 'انبار مرکزی', 'general', 1, NOW(), NOW() FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM acc_warehouses WHERE workspace_id=? AND company_id=? AND code='WH-1')")
    ->execute([$wid, $cid, $wid, $cid]);

$pdo->prepare("INSERT INTO acc_cash_accounts (workspace_id,company_id,account_kind,code,name,opening_balance,active,created_at,updated_at)
    SELECT ?, ?, 'bank', 'BNK-1', 'بانک نمونه', 0, 1, NOW(), NOW() FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM acc_cash_accounts WHERE workspace_id=? AND company_id=? AND code='BNK-1')")
    ->execute([$wid, $cid, $wid, $cid]);
$cashId = (int) $pdo->query("SELECT id FROM acc_cash_accounts WHERE workspace_id=$wid AND company_id=$cid AND code='BNK-1' LIMIT 1")->fetchColumn();

foreach ([
    ['1101', 'دریافتنی', 'asset', 'debit'],
    ['1102', 'نقد و بانک', 'asset', 'debit'],
    ['2101', 'پرداختنی', 'liability', 'credit'],
    ['4101', 'فروش', 'income', 'credit'],
    ['5101', 'خرید', 'expense', 'debit'],
] as [$code, $name, $type, $nature]) {
    $pdo->prepare("INSERT INTO acc_accounts (workspace_id,company_id,code,name,account_type,nature,allow_posting,active,created_at,updated_at)
        SELECT ?, ?, ?, ?, ?, ?, 1, 1, NOW(), NOW() FROM DUAL
        WHERE NOT EXISTS (SELECT 1 FROM acc_accounts WHERE workspace_id=? AND company_id=? AND code=?)")
        ->execute([$wid, $cid, $code, $name, $type, $nature, $wid, $cid, $code]);
}
$acc = static fn (string $code): int => (int) $pdo->query(
    "SELECT id FROM acc_accounts WHERE workspace_id=$wid AND company_id=$cid AND code=".$pdo->quote($code).' LIMIT 1'
)->fetchColumn();

$makerId = (int) $pdo->query("SELECT id FROM users WHERE email='admin@example.test' LIMIT 1")->fetchColumn();
if ($makerId < 1) {
    $pdo->prepare("INSERT INTO users (name, email, status, password_hash, role, created_at, updated_at) VALUES (?,?,?,?,?,NOW(),NOW())")
        ->execute(['P23 Maker', 'admin@example.test', 'active', password_hash('AdminLocal!234', PASSWORD_DEFAULT), 'admin']);
    $makerId = (int) $pdo->lastInsertId();
}
$checkerId = (int) $pdo->query("SELECT id FROM users WHERE email='p23-checker@example.test' LIMIT 1")->fetchColumn();
if ($checkerId < 1) {
    $pdo->prepare("INSERT INTO users (name, email, status, password_hash, role, created_at, updated_at) VALUES (?,?,?,?,?,NOW(),NOW())")
        ->execute(['P23 Checker', 'p23-checker@example.test', 'active', password_hash('CheckerLocal!234', PASSWORD_DEFAULT), 'accountant']);
    $checkerId = (int) $pdo->lastInsertId();
}
$approverId = (int) $pdo->query("SELECT id FROM users WHERE email='p23-approver@example.test' LIMIT 1")->fetchColumn();
if ($approverId < 1) {
    $pdo->prepare("INSERT INTO users (name, email, status, password_hash, role, created_at, updated_at) VALUES (?,?,?,?,?,NOW(),NOW())")
        ->execute(['P23 Approver', 'p23-approver@example.test', 'active', password_hash('ApproverLocal!234', PASSWORD_DEFAULT), 'accountant']);
    $approverId = (int) $pdo->lastInsertId();
}
if ($makerId === $checkerId) {
    fwrite(STDERR, "FAIL: maker and checker must differ\n");
    exit(1);
}

$roleId = (int) $pdo->query('SELECT id FROM workspace_roles WHERE workspace_id='.(int) $wid." AND role_key='admin' LIMIT 1")->fetchColumn();
if ($roleId < 1) {
    $pdo->prepare('INSERT INTO workspace_roles (workspace_id, name, role_key, is_system, created_at, updated_at) VALUES (?,?,?,?,NOW(),NOW())')
        ->execute([$wid, 'مدیر P23', 'admin', 1]);
    $roleId = (int) $pdo->lastInsertId();
}

$perms = [
    'ai.use', 'ai.actions.approve',
    'accounting.master.view', 'accounting.master.manage',
    'accounting.view', 'accounting.reports.view', 'accounting.settings.manage',
    'accounting.sales.manage', 'accounting.purchase.view', 'accounting.purchase.manage', 'accounting.vouchers.manage',
    'accounting.treasury.manage',
    'inventory.view', 'inventory.manage',
    'sales.view', 'purchasing.view', 'crm.view', 'procurement.view',
    'workflow.view', 'workflow.manage',
];
foreach ($perms as $i => $key) {
    $pdo->prepare('INSERT IGNORE INTO workspace_permissions (permission_key, title, group_key, sort_order) VALUES (?,?,?,?)')
        ->execute([$key, $key, 'shell', $i]);
    $pid = (int) $pdo->query('SELECT id FROM workspace_permissions WHERE permission_key='.$pdo->quote($key))->fetchColumn();
    $pdo->prepare('INSERT IGNORE INTO workspace_role_permissions (role_id, permission_id) VALUES (?,?)')->execute([$roleId, $pid]);
}
foreach ([$makerId, $checkerId, $approverId] as $uid) {
    $pdo->prepare("INSERT INTO workspace_members (workspace_id,user_id,role_id,status,joined_at,created_at,updated_at)
        SELECT ?,?,?, 'active', NOW(), NOW(), NOW() FROM DUAL
        WHERE NOT EXISTS (SELECT 1 FROM workspace_members WHERE workspace_id=? AND user_id=?)")
        ->execute([$wid, $uid, $roleId, $wid, $uid]);
}

$permList = static function (int $uid) use ($pdo, $wid): array {
    return array_column($pdo->query(
        "SELECT p.permission_key FROM workspace_members m
         JOIN workspace_role_permissions rp ON rp.role_id=m.role_id
         JOIN workspace_permissions p ON p.id=rp.permission_id
         WHERE m.workspace_id=$wid AND m.user_id=$uid"
    )->fetchAll(), 'permission_key');
};

ModuleRegistry::ensureSchema();
$pdo->prepare('INSERT IGNORE INTO workspace_modules (workspace_id, module_key, enabled, updated_at) VALUES (?,?,1,NOW())')
    ->execute([$wid, 'p2p']);
$pdo->exec("UPDATE workspace_modules SET enabled=1, updated_at=NOW() WHERE workspace_id=$wid AND module_key='p2p'");

InProcessKernel::useScope([
    'workspace_id' => $wid,
    'company_id' => $cid,
    'excel_user_id' => $makerId,
    'erpsmart_user_id' => (int) (getenv('P23_ERPSMART_USER_ID') ?: '1'),
    'permissions' => $permList($makerId),
]);
AccountingPostingDomain::setCompanyMap($wid, $cid, $makerId, [
    'receivable_account_id' => $acc('1101'),
    'revenue_account_id' => $acc('4101'),
    'tax_account_id' => 0,
]);
ApPostingDomain::setCompanyMap($wid, $cid, $makerId, [
    'payable_account_id' => $acc('2101'),
    'purchase_account_id' => $acc('5101'),
    'input_vat_account_id' => 0,
    'clearing_account_id' => 0,
    'ppv_account_id' => 0,
]);
if ($cashId > 0) {
    ArSettlementDomain::setCashAccountGl($wid, $cid, $makerId, $cashId, $acc('1102'));
}
InProcessKernel::clearScope();

$fy = $pdo->prepare(
    "SELECT id FROM acc_fiscal_years WHERE workspace_id=? AND company_id=? AND status='open' AND start_date<=? AND end_date>=? LIMIT 1"
);
$fy->execute([$wid, $cid, '2026-11-20', '2026-11-20']);
if ((int) $fy->fetchColumn() < 1) {
    $pdo->prepare(
        "INSERT INTO acc_fiscal_years (workspace_id,company_id,title,start_date,end_date,status,is_active,created_at,updated_at)
         VALUES (?,?,?,?,?,'open',1,NOW(),NOW())"
    )->execute([$wid, $cid, 'P23 RC1 1405', '2026-01-01', '2026-12-31']);
}
$pdo->exec("UPDATE acc_fiscal_years SET status='open', is_active=1 WHERE workspace_id=$wid AND company_id=$cid AND start_date<='2026-11-20' AND end_date>='2026-11-20'");

ShellActorMap::ensureSchema($pdo);
$erpsmartUserId = (int) (getenv('P23_ERPSMART_USER_ID') ?: '1');
$pdo->exec('DELETE FROM shell_actor_bindings WHERE erpsmart_user_id='.$erpsmartUserId);
$pdo->prepare(
    "INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at)
     VALUES (?,?,?,?,'active',NOW(),NOW())"
)->execute([$erpsmartUserId, $makerId, $wid, $cid]);

$pdo->exec('DELETE FROM shell_proposal_transitions');
$pdo->exec('DELETE FROM ai_action_proposals');

echo json_encode([
    'ok' => true,
    'database' => $dbName,
    'workspace_id' => $wid,
    'company_id' => $cid,
    'maker_excel_user_id' => $makerId,
    'checker_excel_user_id' => $checkerId,
    'approver_excel_user_id' => $approverId,
    'erpsmart_user_id' => $erpsmartUserId,
    'warehouse_id' => (int) $pdo->query("SELECT id FROM acc_warehouses WHERE workspace_id=$wid AND company_id=$cid AND code='WH-1'")->fetchColumn(),
    'cash_account_id' => $cashId,
    'supplier_id' => (int) $pdo->query("SELECT id FROM acc_parties WHERE workspace_id=$wid AND company_id=$cid AND code='S-200'")->fetchColumn(),
    'customer_id' => (int) $pdo->query("SELECT id FROM acc_parties WHERE workspace_id=$wid AND company_id=$cid AND code='C-100'")->fetchColumn(),
    'item_id' => (int) $pdo->query("SELECT id FROM acc_items WHERE workspace_id=$wid AND company_id=$cid AND code='SKU-1'")->fetchColumn(),
    'proposals_open' => (int) $pdo->query("SELECT COUNT(*) FROM ai_action_proposals WHERE status='proposed'")->fetchColumn(),
], JSON_UNESCAPED_UNICODE).PHP_EOL;