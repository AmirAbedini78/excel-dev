<?php
/**
 * Disposable CI fixture for shell mapping/scope/posting/form tests.
 * Explicit seed only. Does not run on request boot. Does not deploy.
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require_once $root.'/app/Core/InProcessKernel.php';

function ci_fail(string $msg): never
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

$configPath = $root.'/app/config.php';
if (! is_file($configPath)) {
    $host = getenv('EXCELDEV_DB_HOST') ?: '127.0.0.1';
    $port = (int) (getenv('EXCELDEV_DB_PORT') ?: '3306');
    $name = getenv('EXCELDEV_DB_DATABASE') ?: 'exceldev_sor';
    $user = getenv('EXCELDEV_DB_USERNAME') ?: 'exceldev';
    $pass = getenv('EXCELDEV_DB_PASSWORD') ?: 'exceldev';
    $export = var_export([
        'app_name' => 'Accounting Manager 1405',
        'base_url' => 'http://127.0.0.1:8088',
        'timezone' => 'Asia/Tehran',
        'app_key' => bin2hex(random_bytes(32)),
        'db' => [
            'host' => $host,
            'port' => $port,
            'database' => $name,
            'username' => $user,
            'password' => $pass,
            'charset' => 'utf8mb4',
        ],
    ], true);
    if (file_put_contents($configPath, "<?php\nreturn ".$export.";\n") === false) {
        ci_fail('could not write app/config.php for CI');
    }
}

InProcessKernel::boot($root);
$pdo = pdo();
if ((string) $pdo->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    ci_fail('CI prepare requires database exceldev_sor');
}

$wid = (int) $pdo->query("SELECT id FROM workspaces WHERE status='active' ORDER BY id LIMIT 1")->fetchColumn();
if ($wid < 1) {
    $pdo->prepare("INSERT INTO workspaces (name, slug, status, created_at, updated_at) VALUES (?,?, 'active', NOW(), NOW())")
        ->execute(['فضای CI', 'ci-shell']);
    $wid = (int) $pdo->lastInsertId();
}

InProcessKernel::allowFixtureSeed();
$seeded = InProcessKernel::ensureOperationalRows();
$wid = (int) $seeded['workspace_id'];
$cid = (int) $seeded['company_id'];
if ($wid !== 1) {
    ci_fail('CI prepare requires workspace_id=1 for mapping, posting, and form tests');
}
if ($cid !== 1) {
    ci_fail('CI prepare requires company_id=1 as the first explicit company');
}
$c100 = (int) $pdo->query("SELECT COUNT(*) FROM acc_parties WHERE workspace_id=1 AND company_id=1 AND code='C-100'")->fetchColumn();
if ($c100 !== 1) {
    ci_fail('CI prepare did not seed party C-100');
}

$userId = (int) $pdo->query("SELECT id FROM users WHERE email='admin@example.test' LIMIT 1")->fetchColumn();
if ($userId < 1) {
    $pdo->prepare("INSERT INTO users (name, email, status, password_hash, role, created_at, updated_at) VALUES (?,?,?,?,?,NOW(),NOW())")
        ->execute(['Admin', 'admin@example.test', 'active', password_hash('AdminLocal!234', PASSWORD_DEFAULT), 'admin']);
    $userId = (int) $pdo->lastInsertId();
}
if ($userId !== 1) {
    ci_fail('CI prepare requires excel user id=1');
}

$roleId = (int) $pdo->query('SELECT id FROM workspace_roles WHERE workspace_id='.(int) $wid.' ORDER BY id LIMIT 1')->fetchColumn();
if ($roleId < 1) {
    $pdo->prepare('INSERT INTO workspace_roles (workspace_id, name, role_key, is_system, created_at, updated_at) VALUES (?,?,?,?,NOW(),NOW())')
        ->execute([$wid, 'مدیر', 'admin', 1]);
    $roleId = (int) $pdo->lastInsertId();
}

$perms = [
    'ai.use', 'ai.actions.approve',
    'accounting.master.view', 'accounting.master.manage',
    'accounting.view', 'accounting.reports.view', 'accounting.settings.manage',
    'accounting.sales.manage', 'accounting.purchase.manage', 'accounting.vouchers.manage',
    'accounting.treasury.manage',
    'inventory.view', 'inventory.manage',
    'sales.view', 'purchasing.view', 'crm.view', 'crm.manage',
    'production.view', 'production.manage', 'trade.view', 'trade.manage',
    'workflow.view', 'workflow.manage',
];
foreach ($perms as $i => $key) {
    $pdo->prepare('INSERT IGNORE INTO workspace_permissions (permission_key, title, group_key, sort_order) VALUES (?,?,?,?)')
        ->execute([$key, $key, 'shell', $i]);
    $pid = (int) $pdo->query('SELECT id FROM workspace_permissions WHERE permission_key='.$pdo->quote($key))->fetchColumn();
    $pdo->prepare('INSERT IGNORE INTO workspace_role_permissions (role_id, permission_id) VALUES (?,?)')->execute([$roleId, $pid]);
}

$member = $pdo->prepare('SELECT id FROM workspace_members WHERE workspace_id=? AND user_id=? LIMIT 1');
$member->execute([$wid, $userId]);
if (! $member->fetchColumn()) {
    $pdo->prepare("INSERT INTO workspace_members (workspace_id, user_id, role_id, status, joined_at, created_at, updated_at) VALUES (?,?,?,'active',NOW(),NOW(),NOW())")
        ->execute([$wid, $userId, $roleId]);
}

// Explicit CI fixture only. Request boot must not seed workspace_modules.
ModuleRegistry::ensureSchema();
$moduleInsert = $pdo->prepare('INSERT IGNORE INTO workspace_modules (workspace_id, module_key, enabled, updated_at) VALUES (?,?,?,NOW())');
$moduleEnableDefault = $pdo->prepare('UPDATE workspace_modules SET enabled=1, updated_at=NOW() WHERE workspace_id=? AND module_key=? AND updated_by IS NULL');
foreach (ModuleRegistry::definitions() as $moduleKey => $moduleDef) {
    $moduleInsert->execute([$wid, $moduleKey, ! empty($moduleDef['default_enabled']) ? 1 : 0]);
    if (! empty($moduleDef['implemented']) && ! empty($moduleDef['default_enabled'])) {
        $moduleEnableDefault->execute([$wid, $moduleKey]);
    }
}
$moduleCount = (int) $pdo->query('SELECT COUNT(*) FROM workspace_modules WHERE workspace_id='.(int) $wid)->fetchColumn();
$needed = $pdo->prepare("SELECT COUNT(*) FROM workspace_modules WHERE workspace_id=? AND module_key IN ('production','p2p')");
$needed->execute([$wid]);
if ($moduleCount < 1 || (int) $needed->fetchColumn() !== 2) {
    ci_fail('CI prepare did not seed workspace_modules');
}

$other = (int) $pdo->query('SELECT id FROM companies WHERE workspace_id='.(int) $wid.' AND active=1 AND id<>'.(int) $cid.' ORDER BY id LIMIT 1')->fetchColumn();
if ($other < 1) {
    $pdo->prepare("INSERT INTO companies (name, workspace_id, active, company_type, created_at, updated_at) VALUES (?,?,1,?,NOW(),NOW())")
        ->execute(['شرکت دوم CI', $wid, 'بازرگانی']);
    $other = (int) $pdo->lastInsertId();
    AccountingSchema::seedCompany($wid, $other);
}
if ($other < 2) {
    ci_fail('CI prepare requires a second active company');
}

$erpsmartUserId = 1;
ShellActorMap::ensureSchema($pdo);
$pdo->prepare(
    "INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at)
     VALUES (?,?,?,?,'active',NOW(),NOW())
     ON DUPLICATE KEY UPDATE excel_user_id=VALUES(excel_user_id), status='active', updated_at=NOW()"
)->execute([$erpsmartUserId, $userId, $wid, $cid]);

$laravelRoot = $root.'/erpsmart';
require $laravelRoot.'/vendor/autoload.php';
$app = require $laravelRoot.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$admin = Modules\Users\Models\User::query()->where('email', 'admin@example.test')->first();
if ($admin === null) {
    $admin = Modules\Users\Models\User::query()->create([
        'name' => 'Admin',
        'email' => 'admin@example.test',
        'password' => bcrypt('AdminLocal!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => true,
        'access_api' => true,
    ]);
} else {
    $admin->super_admin = true;
    $admin->access_api = true;
    $admin->save();
}

if ((int) $admin->id !== $erpsmartUserId) {
    $pdo->prepare('UPDATE shell_actor_bindings SET erpsmart_user_id=? WHERE erpsmart_user_id=? AND workspace_id=? AND company_id=?')
        ->execute([(int) $admin->id, $erpsmartUserId, $wid, $cid]);
}

$usableAdmin = (int) $pdo->query(
    "SELECT COUNT(*) FROM shell_actor_bindings WHERE erpsmart_user_id=".(int) $admin->id." AND status='active'"
)->fetchColumn();
if ($usableAdmin !== 1) {
    ci_fail('CI prepare requires exactly one active admin mapping');
}

try {
    $seededFlag = settings('_seeded');
} catch (Throwable $e) {
    $seededFlag = null;
}
if ($seededFlag !== true) {
    (new Modules\Core\Database\Seeders\SettingsSeeder())->run();
}

$installed = $laravelRoot.'/storage/.installed';
if (! is_file($installed)) {
    file_put_contents($installed, 'Installation Date: '.date('Y-m-d').PHP_EOL);
}

echo json_encode([
    'ok' => true,
    'workspace_id' => $wid,
    'company_id' => $cid,
    'other_company_id' => $other,
    'excel_user_id' => $userId,
    'erpsmart_user_id' => (int) $admin->id,
    'workspace_modules' => $moduleCount,
], JSON_UNESCAPED_UNICODE), PHP_EOL;
