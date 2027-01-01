<?php
/**
 * Fixture test for shell actor scope and split proposal transitions.
 * Uses the disposable MySQL started as exceldev_spec_fixture. Does not seed on boot.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root.'/app/Core/DB.php';
require_once $root.'/app/Core/Helpers.php';
require_once $root.'/app/Core/Auth.php';
require_once $root.'/app/Core/Tenant.php';
require_once $root.'/app/Core/Audit.php';
require_once $root.'/app/Core/MasterDataDomain.php';
require_once $root.'/app/Core/AiToolRegistry.php';
require_once $root.'/app/Core/ShellActorMap.php';
require_once $root.'/app/Core/ShellProposalWorkflow.php';
require_once $root.'/app/Core/InProcessKernel.php';

function shell_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function shell_expect(string $code, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e->getMessage() !== $code) {
            shell_fail("expected $code got ".$e->getMessage());
        }
        return;
    }
    shell_fail("expected $code");
}

$gateway = file_get_contents($root.'/erpsmart/modules/AiBridge/app/Services/RootAppGateway.php');
$kernel = file_get_contents($root.'/app/Core/InProcessKernel.php');
$cli = file_get_contents($root.'/tools/root_shell_call.php');
if ($gateway === false || $kernel === false || $cli === false) {
    shell_fail('source missing');
}
if (str_contains($gateway, 'ensureOperationalRows') || str_contains($cli, 'ensureOperationalRows')) {
    shell_fail('request or diagnostic path still seeds operational rows');
}
$bootStart = (int) strpos($kernel, 'function boot(');
$bootEnd = (int) strpos($kernel, 'function allowFixtureSeed');
$boot = substr($kernel, $bootStart, $bootEnd - $bootStart);
if (str_contains($boot, 'ensureOperationalRows') || str_contains($boot, 'ORDER BY id LIMIT 1')) {
    shell_fail('kernel boot still seeds or picks the first company');
}

try {
    InProcessKernel::ensureOperationalRows();
    shell_fail('seed ran without fixture flag');
} catch (RuntimeException $e) {
    if ($e->getMessage() !== 'fixture_seed_forbidden') {
        shell_fail('seed guard: '.$e->getMessage());
    }
}

$fixtureHost = getenv('SHELL_FIXTURE_HOST') ?: '127.0.0.1';
$fixturePort = getenv('SHELL_FIXTURE_PORT') ?: '3319';
$pdo = new PDO(
    'mysql:host='.$fixtureHost.';port='.$fixturePort.';dbname=excel_fixture;charset=utf8mb4',
    'root',
    'fixture_only',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);
\ExcelDev\DB::replaceForTests($pdo);
$pdo->exec('SET NAMES utf8mb4');

foreach ([
    'shell_proposal_transitions',
    'shell_actor_bindings',
    'ai_action_proposals',
    'audit_logs',
    'acc_parties',
    'workspace_role_permissions',
    'workspace_members',
    'workspace_roles',
    'workspace_permissions',
    'companies',
    'users',
    'workspaces',
] as $table) {
    $pdo->exec("DROP TABLE IF EXISTS `$table`");
}

$pdo->exec("CREATE TABLE workspaces (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(190), slug VARCHAR(190), status VARCHAR(30), created_at DATETIME NULL, updated_at DATETIME NULL)");
$pdo->exec("CREATE TABLE users (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(190), email VARCHAR(190), status VARCHAR(30), password_hash VARCHAR(255) NULL, is_platform_admin TINYINT NOT NULL DEFAULT 0, role VARCHAR(40) NULL)");
$pdo->exec("CREATE TABLE companies (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(190), workspace_id INT, active TINYINT, company_type VARCHAR(40) NULL, created_at DATETIME NULL, updated_at DATETIME NULL)");
$pdo->exec("CREATE TABLE workspace_permissions (id INT AUTO_INCREMENT PRIMARY KEY, permission_key VARCHAR(120) UNIQUE, title VARCHAR(190), group_key VARCHAR(80), sort_order INT)");
$pdo->exec("CREATE TABLE workspace_roles (id INT AUTO_INCREMENT PRIMARY KEY, workspace_id INT, name VARCHAR(120), role_key VARCHAR(80))");
$pdo->exec("CREATE TABLE workspace_role_permissions (role_id INT, permission_id INT, PRIMARY KEY (role_id, permission_id))");
$pdo->exec("CREATE TABLE workspace_members (id INT AUTO_INCREMENT PRIMARY KEY, workspace_id INT, user_id INT, role_id INT, status VARCHAR(30))");
$pdo->exec("CREATE TABLE acc_parties (
    id INT AUTO_INCREMENT PRIMARY KEY,
    workspace_id INT NOT NULL,
    company_id INT NOT NULL,
    code VARCHAR(60) NULL,
    name VARCHAR(190) NOT NULL,
    party_type VARCHAR(30) NULL,
    national_id VARCHAR(60) NULL,
    economic_code VARCHAR(60) NULL,
    mobile VARCHAR(40) NULL,
    phone VARCHAR(40) NULL,
    credit_limit DECIMAL(18,2) NULL,
    address VARCHAR(1000) NULL,
    active TINYINT NOT NULL DEFAULT 1,
    created_at DATETIME NULL,
    updated_at DATETIME NULL
)");
ShellActorMap::ensureSchema($pdo);
ShellProposalWorkflow::ensureSchema($pdo);

$pdo->exec("INSERT INTO workspaces (name, slug, status) VALUES ('الف','a','active'),('ب','b','active')");
$pdo->exec("INSERT INTO companies (name, workspace_id, active) VALUES ('شرکت ۱',1,1),('شرکت ۲',1,1),('شرکت ب',2,1)");
$pdo->exec("INSERT INTO users (name, email, status, is_platform_admin) VALUES ('بازیگر','actor@example.test','active',0)");
$perms = ['ai.use', 'ai.actions.approve', 'accounting.master.view', 'accounting.master.manage', 'accounting.reports.view'];
$ins = $pdo->prepare('INSERT INTO workspace_permissions (permission_key, title, group_key, sort_order) VALUES (?,?,?,?)');
foreach ($perms as $i => $key) {
    $ins->execute([$key, $key, 'test', $i]);
}
$pdo->exec("INSERT INTO workspace_roles (workspace_id, name, role_key) VALUES (1,'نقش','clerk'),(2,'نقش ب','clerk')");
$grant = $pdo->prepare('INSERT INTO workspace_role_permissions (role_id, permission_id) SELECT 1, id FROM workspace_permissions WHERE permission_key=?');
foreach ($perms as $key) {
    $grant->execute([$key]);
}
$pdo->exec("INSERT INTO workspace_members (workspace_id, user_id, role_id, status) VALUES (1,1,1,'active')");
$bind = $pdo->prepare('INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at) VALUES (?,?,?,?,?,NOW(),NOW())');
$bind->execute([7, 1, 1, 1, 'active']);
$bind->execute([7, 1, 1, 2, 'active']);
$bind->execute([8, 1, 2, 3, 'active']);

$scopeA = ShellActorMap::resolve($pdo, 7, 1, 1);
$scopeB = ShellActorMap::resolve($pdo, 7, 1, 2);
if ((int) $scopeA['company_id'] !== 1 || (int) $scopeB['company_id'] !== 2) {
    shell_fail('explicit company map collapsed to one company');
}
shell_expect('scope_unmapped', static fn () => ShellActorMap::resolve($pdo, 99, 1, 1));
shell_expect('scope_required', static fn () => ShellActorMap::resolve($pdo, 7, 0, 1));
shell_expect('membership_revoked', static function () use ($pdo): void {
    ShellActorMap::resolve($pdo, 8, 2, 3);
});
$pdo->exec("UPDATE workspace_members SET status='removed' WHERE workspace_id=1");
shell_expect('membership_revoked', static fn () => ShellActorMap::resolve($pdo, 7, 1, 1));
$pdo->exec("UPDATE workspace_members SET status='active' WHERE workspace_id=1");
$scopeA = ShellActorMap::resolve($pdo, 7, 1, 1);

$args = json_encode([
    'domain' => 'master',
    'entity' => 'customer',
    'operation' => 'create',
    'data' => ['name' => 'مشتری آزمایش', 'code' => 'C-T'],
    'physical_delete' => false,
], JSON_UNESCAPED_UNICODE);
$pdo->prepare("INSERT INTO ai_action_proposals
    (workspace_id, company_id, job_id, tool_name, idempotency_key, arguments_json, summary, risk_level, requires_approval, status, proposed_at, row_version)
    VALUES (1,1,0,'propose_master_data_operation','seed-a',?,'ایجاد مشتری','low',1,'proposed',NOW(),1)")->execute([$args]);
$masterId = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO ai_action_proposals
    (workspace_id, company_id, job_id, tool_name, idempotency_key, arguments_json, summary, risk_level, requires_approval, status, proposed_at, row_version)
    VALUES (1,2,0,'propose_master_data_operation','seed-b','{}','شرکت دیگر','low',1,'proposed',NOW(),1)")->execute();
$otherId = (int) $pdo->lastInsertId();
$pdo->prepare("INSERT INTO ai_action_proposals
    (workspace_id, company_id, job_id, tool_name, idempotency_key, arguments_json, summary, risk_level, requires_approval, status, proposed_at, row_version)
    VALUES (1,1,0,'create_voucher_draft','seed-v','{}','سند','high',1,'approved',NOW(),4)")->execute();
$voucherId = (int) $pdo->lastInsertId();

shell_expect('proposal_not_scoped', static fn () => ShellProposalWorkflow::detail($pdo, $scopeA, $otherId));
$detail = ShellProposalWorkflow::detail($pdo, $scopeA, $masterId);
if (($detail['effect']['posting'] ?? '') !== 'on_execute_only' || ($detail['mutation'] ?? true) !== false) {
    shell_fail('detail preview mutated or hid the effect');
}

Tenant::bindServiceContext(1, ['ai.use', 'ai.actions.approve', 'accounting.master.manage', 'accounting.master.view']);
$narrow = $scopeA;
$narrow['permissions'] = ['ai.use'];
shell_expect('permission_denied', static fn () => ShellProposalWorkflow::transition($pdo, $narrow, 'execute', $masterId, 1, 'no-rights-1234'));
if ((int) $pdo->query('SELECT COUNT(*) FROM acc_parties')->fetchColumn() !== 0) {
    shell_fail('denied execute wrote a party');
}

shell_expect('invalid_transition', static fn () => ShellProposalWorkflow::transition($pdo, $scopeA, 'execute', $masterId, 1, 'too-early-1234'));
$approved = ShellProposalWorkflow::transition($pdo, $scopeA, 'approve', $masterId, 1, 'approve-once-1234');
if (($approved['status'] ?? '') !== 'approved' || ($approved['executed'] ?? true) !== false) {
    shell_fail('approve executed');
}
if ((int) $pdo->query('SELECT COUNT(*) FROM acc_parties')->fetchColumn() !== 0) {
    shell_fail('approve wrote a party');
}
$replay = ShellProposalWorkflow::transition($pdo, $scopeA, 'approve', $masterId, 1, 'approve-once-1234');
if (($replay['replay'] ?? false) !== true) {
    shell_fail('approve replay was treated as a new transition');
}
if ((int) $pdo->query("SELECT COUNT(*) FROM shell_proposal_transitions WHERE proposal_id=$masterId AND action='approve'")->fetchColumn() !== 1) {
    shell_fail('approve replay wrote a second audit transition');
}
shell_expect('version_conflict', static fn () => ShellProposalWorkflow::transition($pdo, $scopeA, 'approve', $masterId, 1, 'approve-other-1234'));

try {
    ShellProposalWorkflow::transition($pdo, $scopeA, 'execute', $voucherId, 4, 'voucher-exec-1234');
    shell_fail('voucher execute with empty args should not succeed');
} catch (Throwable $e) {
    if (! str_contains($e->getMessage(), 'آرتیکل') && $e->getMessage() !== 'permission_denied') {
        shell_fail('voucher execute with invalid args: '.$e->getMessage());
    }
}
if ((string) $pdo->query("SELECT status FROM ai_action_proposals WHERE id=$voucherId")->fetchColumn() !== 'approved') {
    shell_fail('failed voucher execute changed status');
}

$executed = ShellProposalWorkflow::transition($pdo, $scopeA, 'execute', $masterId, 2, 'execute-once-1234');
if (($executed['executed'] ?? false) !== true || ($executed['posting'] ?? '') !== 'master_data') {
    shell_fail('master execute did not report the domain write');
}
if ((int) $pdo->query('SELECT COUNT(*) FROM acc_parties WHERE company_id=1')->fetchColumn() !== 1) {
    shell_fail('master execute did not persist one party');
}
$name = (string) $pdo->query("SELECT name FROM acc_parties WHERE company_id=1")->fetchColumn();
if ($name !== 'مشتری آزمایش') {
    shell_fail('party name mismatch: '.$name);
}
$again = ShellProposalWorkflow::transition($pdo, $scopeA, 'execute', $masterId, 2, 'execute-once-1234');
if (($again['replay'] ?? false) !== true || (int) $pdo->query('SELECT COUNT(*) FROM acc_parties')->fetchColumn() !== 1) {
    shell_fail('execute replay posted again');
}
shell_expect('proposal_not_scoped', static fn () => ShellProposalWorkflow::transition($pdo, $scopeB, 'approve', $masterId, 3, 'cross-company-1234'));

echo "SHELL SCOPE PROPOSAL TEST: PASS\n";
exit(0);
