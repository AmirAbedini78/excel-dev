<?php
/**
 * Mapping admin API: list/create/revoke shell_actor_bindings only.
 * Non-admin denied. Unmapped actors cannot read or write. No first-company fallback.
 * Mapping writes must not insert or update ErpSmart users or excel users.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Modules\AiBridge\Support\SorForms;
use Modules\Users\Models\User;

function map_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function map_check(bool $ok, string $msg): void
{
    if (! $ok) {
        map_fail($msg);
    }
}

map_check(SorForms::boot(), 'root kernel unavailable');
$db = pdo();
if ((string) $db->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    map_fail('mapping test requires the exceldev_sor database');
}

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
map_check($admin !== null, 'super admin missing');

$api = function (User $user, string $method, string $uri, array $data = []) use ($app, $kernel): array {
    $app['auth']->forgetGuards();
    $app['auth']->guard('web')->setUser($user);
    $app['auth']->guard('sanctum')->setUser($user);
    $request = Request::create('/api'.$uri, $method, [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ], $data ? json_encode($data) : null);
    $response = $kernel->handle($request);

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: [], (string) $response->getContent()];
};
$get = function (User $user, string $uri, array $query = []) use ($app, $kernel): array {
    $app['auth']->forgetGuards();
    $app['auth']->guard('web')->setUser($user);
    $app['auth']->guard('sanctum')->setUser($user);
    $request = Request::create('/api'.$uri, 'GET', $query, [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]);
    $response = $kernel->handle($request);

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: [], (string) $response->getContent()];
};

$liveAdminBinding = $db->query(
    'SELECT id, erpsmart_user_id, excel_user_id, workspace_id, company_id, status FROM shell_actor_bindings WHERE erpsmart_user_id='.(int) $admin->id.' ORDER BY id'
)->fetchAll();
map_check($liveAdminBinding !== [], 'live admin mapping missing');

$excelUsersBefore = $db->query('SELECT id, name, email, status, role FROM users ORDER BY id')->fetchAll();
$tag = 'P07MAP'.strtoupper(bin2hex(random_bytes(3)));
$createdUsers = [];
$createdBindings = [];
$createdParty = 0;
$otherCompany = (int) $db->query('SELECT id FROM companies WHERE workspace_id=1 AND active=1 AND id<>1 ORDER BY id LIMIT 1')->fetchColumn();
map_check($otherCompany > 1, 'a second company is required');

$makeUser = static function (string $suffix, bool $super) use (&$createdUsers, $tag): User {
    $user = User::query()->create([
        'name' => $tag.' '.$suffix,
        'email' => strtolower($tag).'.'.$suffix.'@example.test',
        'password' => bcrypt('MapTest!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => $super,
        'access_api' => true,
    ]);
    $createdUsers[] = (int) $user->id;

    return $user;
};

$cleanup = static function () use ($db, &$createdUsers, &$createdBindings, &$createdParty, $admin, $liveAdminBinding): void {
    if ($createdParty > 0) {
        $db->prepare('DELETE FROM acc_parties WHERE id=?')->execute([$createdParty]);
    }
    foreach ($createdBindings as $id) {
        $db->prepare('DELETE FROM shell_actor_bindings WHERE id=?')->execute([(int) $id]);
    }
    foreach ($createdUsers as $uid) {
        $db->prepare('DELETE FROM shell_actor_bindings WHERE erpsmart_user_id=?')->execute([(int) $uid]);
        User::query()->whereKey($uid)->delete();
    }
    $keepIds = array_map(static fn (array $row): int => (int) $row['id'], $liveAdminBinding);
    if ($keepIds !== []) {
        $in = implode(',', $keepIds);
        $db->exec('DELETE FROM shell_actor_bindings WHERE erpsmart_user_id='.(int) $admin->id.' AND id NOT IN ('.$in.')');
        foreach ($liveAdminBinding as $row) {
            $db->prepare('UPDATE shell_actor_bindings SET excel_user_id=?, workspace_id=?, company_id=?, status=?, updated_at=NOW() WHERE id=?')
                ->execute([(int) $row['excel_user_id'], (int) $row['workspace_id'], (int) $row['company_id'], (string) $row['status'], (int) $row['id']]);
        }
    }
};

try {
    $nonAdmin = $makeUser('clerk', false);
    $unmapped = $makeUser('unmapped', true);
    $companyB = $makeUser('companyb', true);
    $erpUsersAfterFixture = User::query()->orderBy('id')->get(['id', 'name', 'email', 'super_admin'])->toArray();

    [$status] = $get($nonAdmin, '/aibridge/mapping');
    map_check($status === 403, "non-admin list returned $status");
    [$status] = $api($nonAdmin, 'POST', '/aibridge/mapping', [
        'erpsmart_user_id' => (int) $unmapped->id,
        'excel_user_id' => 1,
        'workspace_id' => 1,
        'company_id' => 1,
    ]);
    map_check($status === 403, "non-admin create returned $status");

    [$status, $listed] = $get($admin, '/aibridge/mapping');
    map_check($status === 200 && ! empty($listed['ok']), 'admin list failed: '.json_encode($listed, JSON_UNESCAPED_UNICODE));
    map_check(isset($listed['bindings']) && is_array($listed['bindings']), 'admin list missing bindings');
    map_check(($listed['wrote_tables'] ?? ['shell_actor_bindings']) === ['shell_actor_bindings'] || ! isset($listed['wrote_tables']), 'list claimed extra tables');

    [$status, $missing] = $api($admin, 'POST', '/aibridge/mapping', [
        'erpsmart_user_id' => (int) $unmapped->id,
        'excel_user_id' => 1,
        'workspace_id' => 1,
    ]);
    map_check($status === 422, "missing company returned $status");
    map_check(($missing['error'] ?? '') === 'mapping_fields_required', 'missing company did not require explicit fields');
    map_check(str_contains((string) ($missing['message'] ?? ''), 'شرکت'), 'missing company message is not Persian');
    map_check((int) $db->query('SELECT COUNT(*) FROM shell_actor_bindings WHERE erpsmart_user_id='.(int) $unmapped->id)->fetchColumn() === 0, 'missing company wrote a first-company fallback');

    $bindingsBefore = (int) $db->query('SELECT COUNT(*) FROM shell_actor_bindings')->fetchColumn();
    [$status, $created] = $api($admin, 'POST', '/aibridge/mapping', [
        'erpsmart_user_id' => (int) $companyB->id,
        'excel_user_id' => 1,
        'workspace_id' => 1,
        'company_id' => $otherCompany,
    ]);
    map_check($status === 200 && ! empty($created['ok']), 'admin create failed: '.json_encode($created, JSON_UNESCAPED_UNICODE));
    map_check(($created['wrote_tables'] ?? []) === ['shell_actor_bindings'], 'create wrote tables other than shell_actor_bindings');
    $createdBindings[] = (int) ($created['binding']['id'] ?? 0);
    map_check($createdBindings[0] > 0, 'create did not return a binding id');
    map_check((int) $db->query('SELECT COUNT(*) FROM shell_actor_bindings')->fetchColumn() === $bindingsBefore + 1, 'create did not insert one mapping row');
    map_check((int) $db->query('SELECT company_id FROM shell_actor_bindings WHERE id='.$createdBindings[0])->fetchColumn() === $otherCompany, 'create stored the wrong company');

    $excelUsersAfterWrite = $db->query('SELECT id, name, email, status, role FROM users ORDER BY id')->fetchAll();
    map_check($excelUsersAfterWrite === $excelUsersBefore, 'mapping write changed excel users');
    $erpUsersAfterWrite = User::query()->orderBy('id')->get(['id', 'name', 'email', 'super_admin'])->toArray();
    map_check($erpUsersAfterWrite === $erpUsersAfterFixture, 'mapping write changed ErpSmart users');

    [$status, $scopeB] = $get($companyB, '/aibridge/scope');
    map_check($status === 200, "company B scope returned $status");
    $usableB = array_values(array_filter($scopeB['bindings'] ?? [], static fn ($row) => ! empty($row['usable'])));
    map_check(count($usableB) === 1 && (int) $usableB[0]['company_id'] === $otherCompany, 'company B mapping collapsed');

    [$status, $partiesB] = $get($companyB, '/parties');
    map_check($status === 200, "company B parties returned $status");
    $rowsB = $partiesB['data'] ?? $partiesB;
    $encodedB = json_encode($rowsB, JSON_UNESCAPED_UNICODE);
    map_check(! str_contains((string) $encodedB, 'C-100'), 'company B leaked company A party C-100');

    [$status, $partiesAdmin] = $get($admin, '/parties');
    map_check($status === 200, "admin parties returned $status");
    map_check(str_contains(json_encode($partiesAdmin, JSON_UNESCAPED_UNICODE), 'C-100'), 'company A admin could not see C-100');

    [$status, $scopeEmpty] = $get($unmapped, '/aibridge/scope');
    map_check($status === 200, "unmapped scope returned $status");
    $usableEmpty = array_values(array_filter($scopeEmpty['bindings'] ?? [], static fn ($row) => ! empty($row['usable'])));
    map_check($usableEmpty === [], 'unmapped user received a usable mapping');
    map_check(empty($scopeEmpty['company_id']), 'unmapped user received a default company');

    [$status, $partiesEmpty] = $get($unmapped, '/parties');
    $encodedEmpty = json_encode($partiesEmpty, JSON_UNESCAPED_UNICODE);
    map_check(! str_contains((string) $encodedEmpty, 'C-100'), 'unmapped user saw C-100');
    $emptyRows = $partiesEmpty['data'] ?? [];
    map_check($emptyRows === [] || $emptyRows === null || $status === 403, 'unmapped user received party rows');
    map_check($status === 200 || $status === 403, "unmapped parties returned $status");

    $partyCountBefore = (int) $db->query('SELECT COUNT(*) FROM acc_parties')->fetchColumn();
    [$status] = $api($unmapped, 'POST', '/parties', [
        'code' => $tag,
        'name' => $tag.' blocked',
        'party_type' => 'customer',
        'idempotency_key' => $tag.'-blocked',
    ]);
    map_check(in_array($status, [403, 422], true), "unmapped write returned $status");
    map_check((int) $db->query('SELECT COUNT(*) FROM acc_parties')->fetchColumn() === $partyCountBefore, 'unmapped write inserted a party');
    map_check((int) $db->query("SELECT COUNT(*) FROM acc_parties WHERE code=".$db->quote($tag))->fetchColumn() === 0, 'unmapped write stored the tagged party');

    [$status, $revoked] = $api($admin, 'POST', '/aibridge/mapping/'.$createdBindings[0].'/revoke');
    map_check($status === 200 && ($revoked['binding']['binding_status'] ?? '') === 'revoked', 'admin revoke failed: '.json_encode($revoked, JSON_UNESCAPED_UNICODE));
    map_check(($revoked['wrote_tables'] ?? []) === ['shell_actor_bindings'], 'revoke wrote tables other than shell_actor_bindings');
    [$status] = $api($nonAdmin, 'POST', '/aibridge/mapping/'.$createdBindings[0].'/revoke');
    map_check($status === 403, "non-admin revoke returned $status");

    $excelUsersAfterRevoke = $db->query('SELECT id, name, email, status, role FROM users ORDER BY id')->fetchAll();
    map_check($excelUsersAfterRevoke === $excelUsersBefore, 'revoke changed excel users');
    $erpUsersAfterRevoke = User::query()->orderBy('id')->get(['id', 'name', 'email', 'super_admin'])->toArray();
    map_check($erpUsersAfterRevoke === $erpUsersAfterFixture, 'revoke changed ErpSmart users');

    $src = file_get_contents($root.'/erpsmart/modules/AiBridge/app/Http/Controllers/ShellMappingController.php');
    map_check(is_string($src) && ! str_contains($src, 'ORDER BY id LIMIT 1'), 'mapping controller picks a first row');
    $mapSrc = file_get_contents($root.'/app/Core/ShellActorMap.php');
    map_check(is_string($mapSrc) && str_contains($mapSrc, 'shell_actor_bindings'), 'mapping writes left ShellActorMap');
    map_check(! preg_match('/INSERT INTO users|UPDATE users|INSERT INTO `users`/i', (string) $mapSrc), 'ShellActorMap writes the users table');
} catch (Throwable $e) {
    $cleanup();
    map_fail($e->getMessage().' @ '.$e->getFile().':'.$e->getLine());
}

$cleanup();
$restored = $db->query(
    'SELECT id, excel_user_id, workspace_id, company_id, status FROM shell_actor_bindings WHERE erpsmart_user_id='.(int) $admin->id." AND status='active' ORDER BY id"
)->fetchAll();
map_check($restored !== [], 'live admin mapping was not restored');
map_check((int) $db->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn() === 1, 'C-100 seed row missing after cleanup');
echo "SHELL MAPPING ADMIN TEST: PASS\n";
exit(0);
