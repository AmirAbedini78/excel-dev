<?php
/**
 * P22 identity runbook guards: no SaaS/tenant → workspace auto-wire on boot;
 * unmapped actor cannot see fixture C-100; explicit shell_actor_bindings only.
 * Complements php_shell_mapping_admin_test.php (runtime) and scope_proposal (kernel).
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Http\Request;
use Modules\AiBridge\Services\RootAppGateway;
use Modules\Users\Models\User;

function id_saas_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function id_saas_check(bool $ok, string $msg): void
{
    if (! $ok) {
        id_saas_fail($msg);
    }
}

$runbook = $root.'/docs/ai/audit/07-IDENTITY-RUNBOOK.md';
id_saas_check(is_file($runbook), 'P22 runbook 07-IDENTITY-RUNBOOK.md missing');
$runbookText = (string) file_get_contents($runbook);
id_saas_check(str_contains($runbookText, 'saas_module_active'), 'runbook must document saas_module_active gate');
id_saas_check(str_contains($runbookText, 'modules_statuses.json'), 'runbook must document modules_statuses Saas flag');
id_saas_check(
    ! preg_match('/مستأجر می‌تواند در CRM کار کند/u', $runbookText),
    'runbook must not claim CRM works for inactive SaaS tenant'
);

id_saas_check(\Modules\AiBridge\Support\SorForms::boot(), 'root kernel unavailable');
$db = pdo();
if ((string) $db->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    id_saas_fail('identity saas test requires exceldev_sor');
}

$paths = [
    $root.'/erpsmart/modules/AiBridge/app/Services/RootAppGateway.php',
    $root.'/erpsmart/modules/AiBridge/app/Http/Controllers/ShellMappingController.php',
    $root.'/app/Core/ShellActorMap.php',
    $root.'/app/Core/InProcessKernel.php',
];
$saasDir = $root.'/erpsmart/modules/Saas/app';
if (is_dir($saasDir)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($saasDir, RecursiveDirectoryIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->isFile() && str_ends_with($file->getFilename(), '.php')) {
            $paths[] = $file->getPathname();
        }
    }
}
foreach ($paths as $path) {
    $src = @file_get_contents($path);
    if ($src === false) {
        continue;
    }
    $rel = str_replace($root.DIRECTORY_SEPARATOR, '', $path);
    id_saas_check(
        ! preg_match('/INSERT\s+INTO\s+shell_actor_bindings.*tenant/i', $src)
        && ! preg_match('/shell_actor_bindings.*\btenants\b/i', $src),
        "$rel appears to wire SaaS tenants into shell_actor_bindings"
    );
    if (str_contains($rel, 'Saas'.DIRECTORY_SEPARATOR)) {
        id_saas_check(
            ! str_contains($src, 'shell_actor_bindings'),
            "$rel references shell_actor_bindings (forbidden auto-bridge)"
        );
        id_saas_check(
            ! preg_match('/\bworkspaces\b.*INSERT|INSERT.*\bworkspaces\b/i', $src)
            || ! preg_match('/tenant/i', $src),
            "$rel may create excel workspaces from SaaS tenants"
        );
    }
}

$gateway = file_get_contents($root.'/erpsmart/modules/AiBridge/app/Services/RootAppGateway.php');
id_saas_check(is_string($gateway) && ! str_contains($gateway, 'ensureOperationalRows'), 'RootAppGateway seeds on request');
$bootKernel = static function () use ($app): void {
    $app->make(RootAppGateway::class);
};

$fixtureQueries = [
    'C-100' => "SELECT COUNT(*) FROM acc_parties WHERE code='C-100'",
    'S-200' => "SELECT COUNT(*) FROM acc_parties WHERE code='S-200'",
    'SKU-1' => "SELECT COUNT(*) FROM acc_items WHERE code='SKU-1'",
    'WH-1' => "SELECT COUNT(*) FROM acc_warehouses WHERE code='WH-1'",
    'INV-1' => "SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'",
    'BNK-1' => "SELECT COUNT(*) FROM acc_cash_accounts WHERE code='BNK-1'",
    'CHK-100' => "SELECT COUNT(*) FROM acc_checks WHERE check_no='CHK-100'",
    '1101' => "SELECT COUNT(*) FROM acc_accounts WHERE code='1101'",
    '4101' => "SELECT COUNT(*) FROM acc_accounts WHERE code='4101'",
];
foreach ($fixtureQueries as $code => $sql) {
    id_saas_check((int) $db->query($sql)->fetchColumn() === 1, $code.' seed fixture missing');
}

$tag = 'P22ID'.strtoupper(bin2hex(random_bytes(3)));
$createdUserId = 0;
$bindingsBefore = (int) $db->query('SELECT COUNT(*) FROM shell_actor_bindings')->fetchColumn();

try {
    $user = User::query()->create([
        'name' => $tag.' SaaS probe',
        'email' => strtolower($tag).'@example.test',
        'password' => bcrypt('Probe!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => true,
        'access_api' => true,
    ]);
    $createdUserId = (int) $user->id;

    $bootKernel();
    $bootKernel();
    $bindingsAfterBoot = (int) $db->query('SELECT COUNT(*) FROM shell_actor_bindings')->fetchColumn();
    id_saas_check($bindingsAfterBoot === $bindingsBefore, 'Laravel/root boot inserted shell_actor_bindings without admin mapping');

    $rowCount = (int) $db->query('SELECT COUNT(*) FROM shell_actor_bindings WHERE erpsmart_user_id='.$createdUserId)->fetchColumn();
    id_saas_check($rowCount === 0, 'new ErpSmart user received automatic tenant→workspace binding');

    $gw = $app->make(RootAppGateway::class);
    $listed = $gw->bindings($createdUserId);
    id_saas_check($listed === [], 'gateway bindings() non-empty for unmapped user');

    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $app['auth']->forgetGuards();
    $app['auth']->guard('web')->setUser($user);
    $app['auth']->guard('sanctum')->setUser($user);
    $request = Request::create('/api/parties', 'GET', [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]);
    $response = $kernel->handle($request);
    $body = (string) $response->getContent();
    id_saas_check(! str_contains($body, 'C-100'), 'unmapped super-admin saw C-100 in parties API');
    id_saas_check(in_array($response->getStatusCode(), [200, 403], true), 'unexpected parties status for unmapped user');

    $scopeReq = Request::create('/api/aibridge/scope', 'GET', [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]);
    $scopeRes = $kernel->handle($scopeReq);
    $scopePayload = json_decode((string) $scopeRes->getContent(), true) ?: [];
    $usable = array_values(array_filter($scopePayload['bindings'] ?? [], static fn ($row) => ! empty($row['usable'])));
    id_saas_check($usable === [], 'unmapped user has usable scope after boot');
    id_saas_check(empty($scopePayload['company_id']), 'unmapped user got default company_id');
} finally {
    if ($createdUserId > 0) {
        $db->prepare('DELETE FROM shell_actor_bindings WHERE erpsmart_user_id=?')->execute([$createdUserId]);
        User::query()->whereKey($createdUserId)->delete();
    }
}

$mapSrc = (string) file_get_contents($root.'/app/Core/ShellActorMap.php');
id_saas_check(str_contains($mapSrc, 'no first-company fallback'), 'ShellActorMap fail-closed policy drifted');
id_saas_check(! preg_match('/ORDER BY\s+id\s+LIMIT\s+1/i', $mapSrc), 'ShellActorMap picks first row by id');

echo "SHELL IDENTITY SAAS TEST: PASS\n";
exit(0);