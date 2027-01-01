<?php
/**
 * R01 / ED-TEN-001: Tenant::boot first-workspace fallback stays on the standalone
 * root app and fail-closes on the shell / InProcessKernel path.
 * Does not seed on boot. Does not write live exceldev_sor fixture rows.
 */
declare(strict_types=1);

$root = dirname(__DIR__);

function tfc_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function tfc_check(bool $ok, string $msg): void
{
    if (! $ok) {
        tfc_fail($msg);
    }
}

function tfc_expect(string $code, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e->getMessage() !== $code) {
            tfc_fail("expected $code got ".$e->getMessage());
        }
        return;
    }
    tfc_fail("expected $code");
}

function tfc_php_flags(): string
{
    if (extension_loaded('pdo_mysql') && php_ini_loaded_file()) {
        return '';
    }
    $dir = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'ext';
    if (! is_dir($dir)) {
        return '';
    }
    $flags = ' -d extension_dir='.escapeshellarg($dir);
    foreach (['pdo_mysql', 'mbstring', 'openssl', 'curl', 'fileinfo', 'zip', 'gd', 'sodium'] as $ext) {
        if (! extension_loaded($ext) && is_file($dir.DIRECTORY_SEPARATOR.'php_'.$ext.'.dll')) {
            $flags .= ' -d extension='.$ext;
        } elseif (extension_loaded($ext)) {
            $flags .= ' -d extension='.$ext;
        }
    }

    return $flags;
}

function tfc_run_child(string $mode): void
{
    $cmd = escapeshellarg(PHP_BINARY).tfc_php_flags().' '.escapeshellarg(__FILE__).' '.$mode;
    passthru($cmd, $code);
    if ($code !== 0) {
        tfc_fail('child '.$mode.' exited '.$code);
    }
}

function tfc_local_root_config(): array
{
    $cfg = require dirname(__DIR__).'/app/config.php';
    tfc_check(is_array($cfg) && isset($cfg['db']), 'root config missing');
    $host = (string) ($cfg['db']['host'] ?? '');
    $isIp = $host === 'localhost' || $host === '127.0.0.1' || (bool) filter_var($host, FILTER_VALIDATE_IP);
    if (PHP_OS_FAMILY === 'Windows' && ! $isIp) {
        $cfg['db']['host'] = '127.0.0.1';
        $cfg['db']['port'] = 3308;
    }

    return $cfg;
}

function tfc_prime_schema_cache(array $cfg): void
{
    require_once dirname(__DIR__).'/app/Core/RuntimeCache.php';
    $pdo = new PDO(
        'mysql:host='.$cfg['db']['host'].';port='.$cfg['db']['port'].';dbname='.$cfg['db']['database'].';charset=utf8mb4',
        (string) $cfg['db']['username'],
        (string) $cfg['db']['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 5]
    );
    tfc_check((string) $pdo->query('SELECT DATABASE()')->fetchColumn() === 'exceldev_sor', 'schema prime requires exceldev_sor');
    $ready = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('shell_actor_bindings','acc_parties','workspaces')")->fetchColumn();
    tfc_check($ready === 3, 'live schema tables missing; refusing kernel boot migrate');
    RuntimeCache::boot(dirname(__DIR__).'/storage/cache', $cfg['db'] ?? []);
    if (! RuntimeCache::schemaReady(RuntimeCache::SCHEMA_VERSION) || ! RuntimeCache::schemaPatchReady()) {
        RuntimeCache::markSchema(RuntimeCache::SCHEMA_VERSION);
    }
}

function tfc_fixture_pdo(): PDO
{
    $host = getenv('SHELL_FIXTURE_HOST') ?: '127.0.0.1';
    $port = getenv('SHELL_FIXTURE_PORT') ?: '3319';

    return new PDO(
        'mysql:host='.$host.';port='.$port.';dbname=excel_fixture;charset=utf8mb4',
        'root',
        'fixture_only',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 5]
    );
}

function tfc_fixture_schema(PDO $pdo): void
{
    foreach ([
        'workspace_role_permissions',
        'workspace_members',
        'workspace_roles',
        'workspace_permissions',
        'companies',
        'users',
        'workspaces',
        'settings',
    ] as $table) {
        $pdo->exec("DROP TABLE IF EXISTS `$table`");
    }
    $pdo->exec("CREATE TABLE workspaces (
        id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(190), slug VARCHAR(190), status VARCHAR(30),
        plan_key VARCHAR(60) NOT NULL DEFAULT 'starter', subscription_status VARCHAR(40) NOT NULL DEFAULT 'trial'
    )");
    $pdo->exec("CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(190), email VARCHAR(190), status VARCHAR(30),
        password_hash VARCHAR(255) NULL, is_platform_admin TINYINT NOT NULL DEFAULT 0, role VARCHAR(40) NULL
    )");
    $pdo->exec("CREATE TABLE companies (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(190), workspace_id INT, active TINYINT)");
    $pdo->exec("CREATE TABLE workspace_permissions (id INT AUTO_INCREMENT PRIMARY KEY, permission_key VARCHAR(120) UNIQUE, title VARCHAR(190), group_key VARCHAR(80), sort_order INT)");
    $pdo->exec("CREATE TABLE workspace_roles (id INT AUTO_INCREMENT PRIMARY KEY, workspace_id INT, name VARCHAR(120), role_key VARCHAR(80))");
    $pdo->exec("CREATE TABLE workspace_role_permissions (role_id INT, permission_id INT, PRIMARY KEY (role_id, permission_id))");
    $pdo->exec("CREATE TABLE workspace_members (id INT AUTO_INCREMENT PRIMARY KEY, workspace_id INT, user_id INT, role_id INT, status VARCHAR(30))");
    $pdo->exec("CREATE TABLE settings (`key` VARCHAR(190) PRIMARY KEY, `value` TEXT NULL, encrypted TINYINT NOT NULL DEFAULT 0, updated_at DATETIME NULL)");
    $pdo->exec("INSERT INTO workspaces (name, slug, status, plan_key, subscription_status) VALUES ('الف','a','active','pro','active'),('ب','b','active','pro','active')");
    $pdo->exec("INSERT INTO users (name, email, status, is_platform_admin, role) VALUES
        ('مدیر','admin@fixture.test','active',1,'admin'),
        ('عضو','member@fixture.test','active',0,'user')");
    $pdo->exec("INSERT INTO companies (name, workspace_id, active) VALUES ('شرکت ۱',1,1),('شرکت ب',2,1)");
    $pdo->exec("INSERT INTO workspace_permissions (permission_key, title, group_key, sort_order) VALUES ('dashboard.view','مشاهده','dashboard',10)");
    $pdo->exec("INSERT INTO workspace_roles (workspace_id, name, role_key) VALUES (1,'مالک','owner'),(2,'مالک ب','owner')");
    $pdo->exec("INSERT INTO workspace_role_permissions (role_id, permission_id) VALUES (1,1),(2,1)");
    $pdo->exec("INSERT INTO workspace_members (workspace_id, user_id, role_id, status) VALUES (2,2,2,'active')");
}

function tfc_boot_session(int $userId): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['user_id'] = $userId;
    unset($_SESSION['workspace_id']);
}

$mode = $argv[1] ?? 'all';

if ($mode === 'all') {
    $tenantSrc = (string) file_get_contents($root.'/app/Core/Tenant.php');
    $kernelSrc = (string) file_get_contents($root.'/app/Core/InProcessKernel.php');
    $bootstrapSrc = (string) file_get_contents($root.'/app/bootstrap.php');
    $gatewaySrc = (string) file_get_contents($root.'/erpsmart/modules/AiBridge/app/Services/RootAppGateway.php');
    $chatSrc = (string) file_get_contents($root.'/erpsmart/modules/AiBridge/app/Services/AiBridgeChatService.php');
    tfc_check($tenantSrc !== '' && $kernelSrc !== '' && $bootstrapSrc !== '', 'source missing');
    tfc_check(str_contains($kernelSrc, 'Tenant::enableShellFailClosed()'), 'kernel boot does not enable shell fail-closed');
    tfc_check(str_contains($tenantSrc, 'function enableShellFailClosed'), 'Tenant::enableShellFailClosed missing');
    tfc_check(str_contains($tenantSrc, "throw new RuntimeException('workspace_required')"), 'shell boot does not fail closed');
    tfc_check(str_contains($bootstrapSrc, 'Tenant::boot()'), 'standalone bootstrap no longer calls Tenant::boot');
    tfc_check(str_contains($tenantSrc, "SELECT * FROM workspaces WHERE status='active' ORDER BY id LIMIT 1"), 'standalone first-workspace fallback was removed');
    tfc_check(str_contains($tenantSrc, 'if(!$selected)$selected=$members[0];'), 'standalone first-membership fallback was removed');
    tfc_check(! str_contains($gatewaySrc, 'ensureOperationalRows'), 'gateway seeds operational rows');
    tfc_check(! str_contains($kernelSrc, 'ensureOperationalRows();'), 'kernel request path seeds operational rows');
    $bootStart = (int) strpos($kernelSrc, 'function boot(');
    $bootEnd = (int) strpos($kernelSrc, 'function allowFixtureSeed');
    $boot = substr($kernelSrc, $bootStart, $bootEnd - $bootStart);
    tfc_check(! str_contains($boot, 'ensureOperationalRows') && ! str_contains($boot, 'ORDER BY id LIMIT 1'), 'kernel boot still seeds or picks the first workspace');
    tfc_check(str_contains($chatSrc, "if (\$this->actor === null)"), 'chat actor guard missing');
    tfc_check(str_contains($chatSrc, "'error' => 'scope_required'"), 'chat without actor is no longer scope_required');

    tfc_run_child('standalone');
    tfc_run_child('failclosed-fixture');
    tfc_run_child('kernel-live');
    tfc_run_child('unmapped-live');
    echo "SHELL TENANT FAIL CLOSED TEST: PASS\n";
    exit(0);
}

require_once $root.'/app/Core/DB.php';
require_once $root.'/app/Core/Helpers.php';
require_once $root.'/app/Core/Auth.php';
require_once $root.'/app/Core/Tenant.php';

if ($mode === 'standalone') {
    tfc_check(! Tenant::shellFailClosed(), 'standalone child started with shell fail-closed already on');
    $pdo = tfc_fixture_pdo();
    \ExcelDev\DB::replaceForTests($pdo);
    tfc_fixture_schema($pdo);

    tfc_boot_session(1);
    Tenant::clearServiceContext();
    Tenant::boot();
    tfc_check(Tenant::id() === 1, 'standalone platform admin did not take first active workspace');
    tfc_check((int) ($_SESSION['workspace_id'] ?? 0) === 1, 'standalone platform admin did not persist first workspace in session');

    tfc_boot_session(2);
    Tenant::clearServiceContext();
    Tenant::boot();
    tfc_check(Tenant::id() === 2, 'standalone ordinary user did not take first membership');

    echo "SHELL TENANT FAIL CLOSED STANDALONE: PASS\n";
    exit(0);
}

if ($mode === 'failclosed-fixture') {
    $pdo = tfc_fixture_pdo();
    \ExcelDev\DB::replaceForTests($pdo);
    tfc_fixture_schema($pdo);
    Tenant::enableShellFailClosed();
    tfc_check(Tenant::shellFailClosed(), 'enableShellFailClosed did not stick');

    tfc_boot_session(1);
    Tenant::clearServiceContext();
    tfc_expect('workspace_required', static fn () => Tenant::boot());
    tfc_expect('workspace_required', static fn () => Tenant::id());
    tfc_expect('workspace_required', static fn () => Tenant::current());
    tfc_check((int) ($_SESSION['workspace_id'] ?? 0) === 0, 'shell boot wrote a first-workspace session fallback');

    Tenant::bindServiceContext(2, ['ai.use', 'accounting.master.view'], 2);
    tfc_check(Tenant::id() === 2, 'bindServiceContext did not scope workspace 2');
    tfc_check(Tenant::inServiceContext(), 'bindServiceContext did not enter service context');
    tfc_check(Tenant::actorId() === 2, 'bindServiceContext lost actor');
    Tenant::boot();
    tfc_check(Tenant::id() === 2, 'boot after bind replaced the mapped workspace');

    Tenant::clearServiceContext();
    tfc_expect('workspace_required', static fn () => Tenant::id());
    tfc_check(! Tenant::inServiceContext(), 'clearServiceContext left service context');

    tfc_boot_session(2);
    Tenant::clearServiceContext();
    tfc_expect('workspace_required', static fn () => Tenant::boot());

    echo "SHELL TENANT FAIL CLOSED FIXTURE: PASS\n";
    exit(0);
}

if ($mode === 'kernel-live') {
    $cfg = tfc_local_root_config();
    $tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'exceldev_r01_kernel_config.php';
    file_put_contents($tmp, "<?php\nreturn ".var_export($cfg, true).";\n");
    putenv('EXCELDEV_CONFIG_PATH='.$tmp);
    tfc_prime_schema_cache($cfg);

    require_once $root.'/app/Core/InProcessKernel.php';
    InProcessKernel::boot($root);
    tfc_check(InProcessKernel::booted(), 'kernel did not boot');
    tfc_check(Tenant::shellFailClosed(), 'kernel boot did not enable fail-closed');
    $dbName = (string) pdo()->query('SELECT DATABASE()')->fetchColumn();
    tfc_check($dbName === 'exceldev_sor', 'kernel-live child requires exceldev_sor, got '.$dbName);

    $before = [
        'C-100' => (int) pdo()->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn(),
        'S-200' => (int) pdo()->query("SELECT COUNT(*) FROM acc_parties WHERE code='S-200'")->fetchColumn(),
        'SKU-1' => (int) pdo()->query("SELECT COUNT(*) FROM acc_items WHERE code='SKU-1'")->fetchColumn(),
        'WH-1' => (int) pdo()->query("SELECT COUNT(*) FROM acc_warehouses WHERE code='WH-1'")->fetchColumn(),
        'INV-1' => (int) pdo()->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn(),
        'BNK-1' => (int) pdo()->query("SELECT COUNT(*) FROM acc_cash_accounts WHERE code='BNK-1'")->fetchColumn(),
        'CHK-100' => (int) pdo()->query("SELECT COUNT(*) FROM acc_checks WHERE check_no='CHK-100'")->fetchColumn(),
        '1101' => (int) pdo()->query("SELECT COUNT(*) FROM acc_accounts WHERE code='1101'")->fetchColumn(),
        '4101' => (int) pdo()->query("SELECT COUNT(*) FROM acc_accounts WHERE code='4101'")->fetchColumn(),
    ];
    foreach ($before as $code => $count) {
        tfc_check($count === 1, $code.' fixture missing before kernel fail-closed check');
    }

    InProcessKernel::clearScope();
    tfc_expect('workspace_required', static fn () => Tenant::boot());
    tfc_expect('workspace_required', static fn () => Tenant::id());

    $wid = (int) pdo()->query("SELECT workspace_id FROM acc_parties WHERE code='C-100' LIMIT 1")->fetchColumn();
    tfc_check($wid > 0, 'C-100 workspace missing');
    Tenant::bindServiceContext($wid, ['accounting.master.view'], 1);
    tfc_check(Tenant::id() === $wid, 'kernel bindServiceContext did not keep mapped workspace');
    InProcessKernel::clearScope();
    tfc_expect('workspace_required', static fn () => Tenant::id());

    try {
        InProcessKernel::ensureOperationalRows();
        tfc_fail('seed ran without fixture flag');
    } catch (RuntimeException $e) {
        tfc_check($e->getMessage() === 'fixture_seed_forbidden', 'seed guard: '.$e->getMessage());
    }

    foreach ($before as $code => $count) {
        $sql = match ($code) {
            'C-100', 'S-200' => "SELECT COUNT(*) FROM acc_parties WHERE code=" . pdo()->quote($code),
            'SKU-1' => "SELECT COUNT(*) FROM acc_items WHERE code='SKU-1'",
            'WH-1' => "SELECT COUNT(*) FROM acc_warehouses WHERE code='WH-1'",
            'INV-1' => "SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'",
            'BNK-1' => "SELECT COUNT(*) FROM acc_cash_accounts WHERE code='BNK-1'",
            'CHK-100' => "SELECT COUNT(*) FROM acc_checks WHERE check_no='CHK-100'",
            default => "SELECT COUNT(*) FROM acc_accounts WHERE code=".pdo()->quote((string) $code),
        };
        tfc_check((int) pdo()->query($sql)->fetchColumn() === $count, $code.' fixture count changed');
    }
    @unlink($tmp);
    echo "SHELL TENANT FAIL CLOSED KERNEL: PASS\n";
    exit(0);
}

if ($mode === 'unmapped-live') {
    putenv('DB_HOST=127.0.0.1');
    putenv('DB_PORT=3308');
    putenv('REDIS_HOST=127.0.0.1');
    putenv('REDIS_PORT=6381');
    putenv('EXCELDEV_DB_HOST=127.0.0.1');
    putenv('EXCELDEV_DB_PORT=3308');
    $_ENV['DB_HOST'] = '127.0.0.1';
    $_ENV['DB_PORT'] = '3308';
    $_ENV['EXCELDEV_DB_HOST'] = '127.0.0.1';
    $_ENV['EXCELDEV_DB_PORT'] = '3308';
    $_SERVER['DB_HOST'] = '127.0.0.1';
    $_SERVER['DB_PORT'] = '3308';
    $_SERVER['EXCELDEV_DB_HOST'] = '127.0.0.1';
    $_SERVER['EXCELDEV_DB_PORT'] = '3308';

    $cfg = tfc_local_root_config();
    $tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'exceldev_r01_unmapped_config.php';
    file_put_contents($tmp, "<?php\nreturn ".var_export($cfg, true).";\n");
    putenv('EXCELDEV_CONFIG_PATH='.$tmp);
    tfc_prime_schema_cache($cfg);

    require $root.'/erpsmart/vendor/autoload.php';
    $app = require $root.'/erpsmart/bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

    tfc_check(\Modules\AiBridge\Support\SorForms::boot(), 'root kernel unavailable');
    $db = pdo();
    tfc_check((string) $db->query('SELECT DATABASE()')->fetchColumn() === 'exceldev_sor', 'unmapped child requires exceldev_sor');
    tfc_check(Tenant::shellFailClosed(), 'shell kernel path is not fail-closed');

    InProcessKernel::clearScope();
    tfc_expect('workspace_required', static fn () => Tenant::id());

    $tag = 'R01UNMAP'.strtoupper(bin2hex(random_bytes(3)));
    $createdUserId = 0;
    $cleanupUnmapped = static function () use ($db, &$createdUserId): void {
        if ($createdUserId > 0) {
            $db->prepare('DELETE FROM shell_actor_bindings WHERE erpsmart_user_id=?')->execute([$createdUserId]);
            \Modules\Users\Models\User::query()->whereKey($createdUserId)->delete();
            $createdUserId = 0;
        }
    };
    register_shutdown_function($cleanupUnmapped);
    try {
        $user = \Modules\Users\Models\User::query()->create([
            'name' => $tag.' unmapped',
            'email' => strtolower($tag).'@example.test',
            'password' => bcrypt('Unmap!234'),
            'timezone' => 'Asia/Tehran',
            'date_format' => 'Y-m-d',
            'time_format' => 'H:i',
            'locale' => 'fa_IR',
            'super_admin' => true,
            'access_api' => true,
        ]);
        $createdUserId = (int) $user->id;
        tfc_check((int) $db->query('SELECT COUNT(*) FROM shell_actor_bindings WHERE erpsmart_user_id='.$createdUserId)->fetchColumn() === 0, 'unmapped user received a binding');

        $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
        $app['auth']->forgetGuards();
        $app['auth']->guard('web')->setUser($user);
        $app['auth']->guard('sanctum')->setUser($user);
        $request = Illuminate\Http\Request::create('/api/parties', 'GET', [], [], [], [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);
        $response = $kernel->handle($request);
        $body = (string) $response->getContent();
        tfc_check(! str_contains($body, 'C-100'), 'unmapped shell actor saw C-100');
        tfc_check(! str_contains($body, 'S-200'), 'unmapped shell actor saw S-200');
        tfc_check(in_array($response->getStatusCode(), [200, 403], true), 'unexpected parties status '.$response->getStatusCode().' body='.$body);

        $app['auth']->forgetGuards();
        $app['auth']->guard('web')->setUser($user);
        $app['auth']->guard('sanctum')->setUser($user);
        $chat = Illuminate\Http\Request::create('/api/aibridge/chat', 'POST', [], [], [], [
            'HTTP_ACCEPT' => 'application/json',
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ], json_encode(['message' => 'مانده طرف حساب'], JSON_UNESCAPED_UNICODE));
        $chatRes = $kernel->handle($chat);
        $chatPayload = json_decode((string) $chatRes->getContent(), true) ?: [];
        $chatError = (string) ($chatPayload['tool_result']['error'] ?? $chatPayload['error'] ?? '');
        $chatReply = (string) ($chatPayload['reply'] ?? '');
        tfc_check(
            $chatError === 'scope_required' || $chatError === 'scope_unmapped' || str_contains($chatReply, 'نگاشت') || str_contains($chatReply, 'شرکت'),
            'chat without mapped actor did not stay fail-closed: '.(string) $chatRes->getContent()
        );
        tfc_check(! str_contains((string) $chatRes->getContent(), 'C-100'), 'chat without mapped actor leaked C-100');
    } finally {
        if ($createdUserId > 0) {
            $db->prepare('DELETE FROM shell_actor_bindings WHERE erpsmart_user_id=?')->execute([$createdUserId]);
            \Modules\Users\Models\User::query()->whereKey($createdUserId)->delete();
        }
        if (isset($tmp) && is_file($tmp)) {
            @unlink($tmp);
        }
    }

    tfc_check((int) $db->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn() === 1, 'C-100 missing after unmapped check');
    echo "SHELL TENANT FAIL CLOSED UNMAPPED: PASS\n";
    exit(0);
}

tfc_fail('unknown mode '.$mode);
