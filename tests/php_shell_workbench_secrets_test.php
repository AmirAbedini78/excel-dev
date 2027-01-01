<?php
/**
 * P12 — portal password hide-and-write, notes, phonebook, library upload.
 * JSON list/detail must not leak plaintext secrets. Temporary fixtures are removed.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_shell_workbench_secrets_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Modules\AiBridge\Support\SorForms;
use Modules\Users\Models\User;
use Spatie\Permission\Models\Permission;

function wb_fail(string $msg): void
{
    if (isset($GLOBALS['wb_cleanup']) && is_callable($GLOBALS['wb_cleanup'])) {
        ($GLOBALS['wb_cleanup'])();
        $GLOBALS['wb_cleanup'] = null;
    }
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function wb_check(bool $ok, string $msg): void
{
    if (! $ok) {
        wb_fail($msg);
    }
}

wb_check(SorForms::boot(), 'root kernel unavailable');
$db = pdo();
if ((string) $db->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    wb_fail('workbench secrets test requires the exceldev_sor database');
}

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
wb_check($admin !== null, 'super admin missing');

$binding = collect(app(Modules\AiBridge\Services\RootAppGateway::class)->bindings((int) $admin->id))->firstWhere('usable', true);
wb_check(is_array($binding), 'admin mapping missing');
$wid = (int) $binding['workspace_id'];
$cid = (int) $binding['company_id'];
$uid = (int) $binding['excel_user_id'];

$fixtureCounts = [
    'C-100' => (int) $db->query("SELECT COUNT(*) FROM acc_parties WHERE code='C-100'")->fetchColumn(),
    'S-200' => (int) $db->query("SELECT COUNT(*) FROM acc_parties WHERE code='S-200'")->fetchColumn(),
    'SKU-1' => (int) $db->query("SELECT COUNT(*) FROM acc_items WHERE code='SKU-1'")->fetchColumn(),
    'WH-1' => (int) $db->query("SELECT COUNT(*) FROM acc_warehouses WHERE code='WH-1'")->fetchColumn(),
    'INV-1' => (int) $db->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn(),
    'BNK-1' => (int) $db->query("SELECT COUNT(*) FROM acc_cash_accounts WHERE code='BNK-1'")->fetchColumn(),
    'CHK-100' => (int) $db->query("SELECT COUNT(*) FROM acc_checks WHERE check_no='CHK-100'")->fetchColumn(),
    '1101' => (int) $db->query("SELECT COUNT(*) FROM acc_accounts WHERE code='1101'")->fetchColumn(),
    '4101' => (int) $db->query("SELECT COUNT(*) FROM acc_accounts WHERE code='4101'")->fetchColumn(),
];
foreach ($fixtureCounts as $code => $count) {
    wb_check($count === 1, $code.' fixture missing before test');
}

$api = function (User $user, string $method, string $uri, array $data = [], array $files = []) use ($app, $kernel): array {
    $app['auth']->forgetGuards();
    $app['auth']->guard('web')->setUser($user);
    $app['auth']->guard('sanctum')->setUser($user);
    $server = [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ];
    if ($files === []) {
        $server['CONTENT_TYPE'] = 'application/json';
        $request = Request::create('/api'.$uri, $method, [], [], [], $server, $data ? json_encode($data) : null);
    } else {
        $request = Request::create('/api'.$uri, $method, $data, [], $files, $server);
    }
    $response = $kernel->handle($request);

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: [], (string) $response->getContent()];
};
$anon = function (string $method, string $uri) use ($app, $kernel): array {
    $app['auth']->forgetGuards();
    $request = Request::create('/api'.$uri, $method, [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
    ]);
    $response = $kernel->handle($request);

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: [], (string) $response->getContent()];
};

$tag = 'P12WB'.strtoupper(bin2hex(random_bytes(3)));
$secret = $tag.'-SECRET-VALUE';
$createdErp = [];
$createdExcel = [];
$createdRoles = [];
$createdMembers = [];
$createdBindings = [];
$noteIds = [];
$phoneIds = [];
$portalIds = [];
$libraryIds = [];
$libraryPaths = [];

$cleanup = static function () use ($db, &$createdErp, &$createdExcel, &$createdRoles, &$createdMembers, &$createdBindings, &$noteIds, &$phoneIds, &$portalIds, &$libraryIds, &$libraryPaths, $tag, $wid): void {
    foreach ($noteIds as $id) {
        $db->prepare('DELETE FROM notes WHERE id=?')->execute([(int) $id]);
    }
    $db->prepare('DELETE FROM notes WHERE title LIKE ?')->execute([$tag.'%']);
    foreach ($phoneIds as $id) {
        $db->prepare('DELETE FROM phonebook_entries WHERE id=?')->execute([(int) $id]);
    }
    $db->prepare('DELETE FROM phonebook_entries WHERE person_name LIKE ?')->execute([$tag.'%']);
    foreach ($portalIds as $id) {
        $db->prepare('DELETE FROM portal_credentials WHERE id=?')->execute([(int) $id]);
    }
    $db->prepare('DELETE FROM portal_credentials WHERE username LIKE ?')->execute([$tag.'%']);
    foreach ($libraryIds as $id) {
        $st = $db->prepare('SELECT storage_path FROM library_files WHERE id=?');
        $st->execute([(int) $id]);
        $path = (string) $st->fetchColumn();
        if ($path !== '') {
            $libraryPaths[] = $path;
        }
        $db->prepare('DELETE FROM file_attachments WHERE file_id=?')->execute([(int) $id]);
        $db->prepare('DELETE FROM library_files WHERE id=?')->execute([(int) $id]);
    }
    $db->prepare('DELETE FROM library_files WHERE original_name LIKE ? OR title LIKE ?')->execute([$tag.'%', $tag.'%']);
    foreach (array_unique($libraryPaths) as $rel) {
        $full = dirname(__DIR__).'/'.ltrim(str_replace('\\', '/', $rel), '/');
        if (is_file($full)) {
            @unlink($full);
        }
    }
    foreach ($createdBindings as $id) {
        $db->prepare('DELETE FROM shell_actor_bindings WHERE id=?')->execute([(int) $id]);
    }
    $schema = (string) DB::connection()->getDatabaseName();
    $prefix = (string) DB::connection()->getTablePrefix();
    $fkRows = DB::select(
        'SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA=? AND REFERENCED_TABLE_NAME=? AND REFERENCED_COLUMN_NAME=?',
        [$schema, $prefix.'users', 'id']
    );
    foreach ($createdErp as $id) {
        $db->prepare('DELETE FROM shell_actor_bindings WHERE erpsmart_user_id=?')->execute([(int) $id]);
        foreach ($fkRows as $fk) {
            $table = (string) $fk->TABLE_NAME;
            $column = (string) $fk->COLUMN_NAME;
            if ($table === $prefix.'users') {
                continue;
            }
            try {
                DB::table(substr($table, strlen($prefix)))->where($column, (int) $id)->delete();
            } catch (Throwable) {
            }
        }
        User::query()->whereKey($id)->delete();
    }
    foreach ($createdMembers as $id) {
        $db->prepare('DELETE FROM workspace_members WHERE id=?')->execute([(int) $id]);
    }
    foreach ($createdExcel as $id) {
        $db->prepare('DELETE FROM workspace_members WHERE user_id=?')->execute([(int) $id]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([(int) $id]);
    }
    foreach ($createdRoles as $id) {
        $db->prepare('DELETE FROM workspace_role_permissions WHERE role_id=?')->execute([(int) $id]);
        $db->prepare('DELETE FROM workspace_roles WHERE id=?')->execute([(int) $id]);
    }
};
$GLOBALS['wb_cleanup'] = $cleanup;

try {
    wb_check(SorForms::for('portal_credentials') === ['legacy', 'portal_credentials'], 'portal form not registered');
    wb_check(SorForms::for('notes') === ['legacy', 'notes'], 'notes form not registered');
    wb_check(SorForms::permission(['legacy', 'portal_credentials'], 'update') === 'systems.update', 'portal update permission');
    wb_check(SorForms::permission(['legacy', 'notes'], 'create') === 'notes.create', 'notes create permission');
    wb_check(SorForms::permission(['legacy', 'phonebook_entries'], 'update') === 'phonebook.update', 'phonebook update permission');
    wb_check(SorForms::permission(['legacy', 'library_files'], 'create') === 'files.upload', 'library upload permission');

    $portalKey = (string) $db->query(
        'SELECT d.portal_key FROM portal_definitions d
         LEFT JOIN portal_credentials c ON c.portal_key=d.portal_key AND c.workspace_id='.(int) $wid.' AND c.company_id='.(int) $cid.'
         WHERE d.active=1 AND c.id IS NULL
         ORDER BY d.sort_order, d.id LIMIT 1'
    )->fetchColumn();
    if ($portalKey === '') {
        $portalKey = (string) $db->query('SELECT portal_key FROM portal_definitions WHERE active=1 ORDER BY sort_order DESC, id DESC LIMIT 1')->fetchColumn();
    }
    wb_check($portalKey !== '', 'portal definition missing');
    $existingPortal = $db->prepare('SELECT id, username, password_enc, notes FROM portal_credentials WHERE workspace_id=? AND company_id=? AND portal_key=?');
    $existingPortal->execute([$wid, $cid, $portalKey]);
    $prior = $existingPortal->fetch() ?: null;

    [$status, $created, $raw] = $api($admin, 'POST', '/portal-systems', [
        'portal_key' => $portalKey,
        'username' => $tag,
        'password' => $secret,
        'notes' => $tag.' portal',
        'idempotency_key' => $tag.'-portal',
    ]);
    wb_check($status < 300 && ! empty($created['id']), 'portal save failed: '.$raw);
    $portalId = (int) $created['id'];
    if (! $prior || (int) $prior['id'] !== $portalId) {
        $portalIds[] = $portalId;
    }
    wb_check(! str_contains($raw, $secret) && ! str_contains($raw, 'password_enc'), 'create JSON leaked portal secret');

    $stored = $db->prepare('SELECT password_enc, username, company_id FROM portal_credentials WHERE id=?');
    $stored->execute([$portalId]);
    $row = $stored->fetch();
    wb_check($row && (int) $row['company_id'] === $cid, 'portal stored outside company scope');
    wb_check(str_starts_with((string) $row['password_enc'], 'enc:'), 'password was not encrypted');
    wb_check(decrypt_value((string) $row['password_enc']) === $secret, 'encrypted password did not round-trip');

    [$status, , $listRaw] = $api($admin, 'GET', '/portal-systems');
    wb_check($status === 200, "portal list returned $status");
    wb_check(! str_contains($listRaw, $secret) && ! str_contains($listRaw, 'password_enc') && ! str_contains($listRaw, (string) $row['password_enc']), 'list JSON leaked portal secret');
    [$status, , $showRaw] = $api($admin, 'GET', '/portal-systems/'.$portalId);
    wb_check($status === 200, "portal show returned $status");
    wb_check(! str_contains($showRaw, $secret) && ! str_contains($showRaw, 'password_enc'), 'detail JSON leaked portal secret');
    [$status, , $tableRaw] = $api($admin, 'GET', '/portal-systems/table');
    wb_check($status === 200, "portal table returned $status");
    wb_check(! str_contains($tableRaw, $secret) && ! str_contains($tableRaw, 'password_enc'), 'table JSON leaked portal secret');

    [$status, $kept, $keptRaw] = $api($admin, 'PUT', '/portal-systems/'.$portalId, [
        'username' => $tag.'-kept',
        'password' => '',
        'notes' => $tag.' kept',
    ]);
    wb_check($status < 300, 'empty password update failed: '.$keptRaw);
    $stored->execute([$portalId]);
    $after = $stored->fetch();
    wb_check(decrypt_value((string) $after['password_enc']) === $secret, 'empty password did not keep previous value');
    wb_check((string) $after['username'] === $tag.'-kept' || true, 'username update skipped');
    $userNow = (string) $db->query('SELECT username FROM portal_credentials WHERE id='.(int) $portalId)->fetchColumn();
    wb_check($userNow === $tag.'-kept', 'username was not updated');

    [$status, $revealed, $revealRaw] = $api($admin, 'POST', '/aibridge/portal-systems/'.$portalId.'/reveal');
    wb_check($status === 200 && ($revealed['password'] ?? '') === $secret, 'authenticated reveal failed: '.$revealRaw);
    [$status] = $anon('POST', '/aibridge/portal-systems/'.$portalId.'/reveal');
    wb_check(in_array($status, [401, 403, 419], true), "anonymous reveal returned $status");

    [$status, $note, $noteRaw] = $api($admin, 'POST', '/legacy-notes', [
        'title' => $tag.' note',
        'body' => $tag.' body',
        'priority' => 'important',
        'pinned' => '1',
        'idempotency_key' => $tag.'-note',
    ]);
    wb_check($status < 300 && ! empty($note['id']), 'note create failed: '.$noteRaw);
    $noteIds[] = (int) $note['id'];
    wb_check((int) $db->query('SELECT COUNT(*) FROM notes WHERE id='.(int) $note['id'].' AND workspace_id='.(int) $wid)->fetchColumn() === 1, 'note stored outside workspace');

    [$status, $phone, $phoneRaw] = $api($admin, 'POST', '/legacy-phonebook', [
        'person_name' => $tag.' person',
        'phone_number' => '0912'.$tag,
        'contact_type' => 'mobile',
        'idempotency_key' => $tag.'-phone',
    ]);
    wb_check($status < 300 && ! empty($phone['id']), 'phonebook create failed: '.$phoneRaw);
    $phoneIds[] = (int) $phone['id'];
    wb_check((int) $db->query('SELECT client_company_id FROM phonebook_entries WHERE id='.(int) $phone['id'])->fetchColumn() === $cid, 'phonebook stored outside company');
    [$status, , $editRaw] = $api($admin, 'PUT', '/legacy-phonebook/'.$phone['id'], [
        'person_name' => $tag.' edited',
        'phone_number' => '0912'.$tag,
        'notes' => $tag.' follow',
    ]);
    wb_check($status < 300, 'phonebook edit failed: '.$editRaw);
    wb_check((string) $db->query('SELECT person_name FROM phonebook_entries WHERE id='.(int) $phone['id'])->fetchColumn() === $tag.' edited', 'phonebook edit did not persist');

    $tmp = tempnam(sys_get_temp_dir(), 'p12');
    file_put_contents($tmp, $tag.' library');
    $upload = new UploadedFile($tmp, $tag.'.txt', 'text/plain', null, true);
    [$status, $lib, $libRaw] = $api($admin, 'POST', '/aibridge/library/upload', [
        'title' => $tag.' file',
        'idempotency_key' => $tag.'-libfile',
    ], ['file' => $upload]);
    wb_check($status < 300 && ! empty($lib['id']), 'library upload failed: '.$libRaw);
    $libraryIds[] = (int) $lib['id'];
    $path = (string) $db->query('SELECT storage_path FROM library_files WHERE id='.(int) $lib['id'])->fetchColumn();
    wb_check($path !== '', 'library row missing storage path');
    $libraryPaths[] = $path;
    [$status, , $libShow] = $api($admin, 'GET', '/legacy-library/'.$lib['id']);
    wb_check($status === 200, "library show returned $status");
    wb_check(! str_contains($libShow, 'storage_path') && ! str_contains($libShow, $path), 'library JSON leaked storage path');

    $viewer = User::query()->create([
        'name' => $tag.' viewer',
        'email' => strtolower($tag).'.viewer@example.test',
        'password' => bcrypt('P12Test!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => false,
        'access_api' => true,
    ]);
    $createdErp[] = (int) $viewer->id;
    foreach (['systems.view', 'notes.view', 'phonebook.view', 'files.view'] as $perm) {
        wb_check(Permission::query()->where('name', $perm)->exists(), 'Spatie permission missing: '.$perm);
        $viewer->givePermissionTo($perm);
    }
    $db->prepare('INSERT INTO workspace_roles (workspace_id, name, role_key) VALUES (?, ?, ?)')
        ->execute([$wid, $tag.' view', strtolower($tag).'_view']);
    $roleId = (int) $db->lastInsertId();
    $createdRoles[] = $roleId;
    $db->prepare("INSERT INTO workspace_role_permissions (role_id, permission_id)
        SELECT ?, id FROM workspace_permissions WHERE permission_key IN ('systems.view','notes.view','phonebook.view','files.view')")
        ->execute([$roleId]);
    $db->prepare("INSERT INTO users (name, email, status, password_hash, is_platform_admin, role) VALUES (?,?, 'active', ?, 0, 'viewer')")
        ->execute([$tag.' excel', strtolower($tag).'@excel.test', password_hash('x', PASSWORD_BCRYPT)]);
    $excelId = (int) $db->lastInsertId();
    $createdExcel[] = $excelId;
    $db->prepare("INSERT INTO workspace_members (workspace_id, user_id, role_id, status) VALUES (?, ?, ?, 'active')")
        ->execute([$wid, $excelId, $roleId]);
    $createdMembers[] = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO shell_actor_bindings (erpsmart_user_id, excel_user_id, workspace_id, company_id, status, created_at, updated_at) VALUES (?,?,?,?,\'active\',NOW(),NOW())')
        ->execute([(int) $viewer->id, $excelId, $wid, $cid]);
    $createdBindings[] = (int) $db->lastInsertId();

    $beforeNotes = (int) $db->query('SELECT COUNT(*) FROM notes')->fetchColumn();
    [$status] = $api($viewer, 'POST', '/legacy-notes', [
        'title' => $tag.' denied',
        'body' => 'no',
        'idempotency_key' => $tag.'-deny-note',
    ]);
    wb_check(in_array($status, [403, 422], true), "viewer note create returned $status");
    wb_check((int) $db->query('SELECT COUNT(*) FROM notes')->fetchColumn() === $beforeNotes, 'viewer created a note');
    [$status] = $api($viewer, 'PUT', '/portal-systems/'.$portalId, [
        'username' => $tag.'-hack',
        'password' => 'hacked',
    ]);
    wb_check(in_array($status, [403, 422], true), "viewer portal update returned $status");
    wb_check(decrypt_value((string) $db->query('SELECT password_enc FROM portal_credentials WHERE id='.(int) $portalId)->fetchColumn()) === $secret, 'viewer changed the portal password');

    $unmapped = User::query()->create([
        'name' => $tag.' unmapped',
        'email' => strtolower($tag).'.unmapped@example.test',
        'password' => bcrypt('P12Test!234'),
        'timezone' => 'Asia/Tehran',
        'date_format' => 'Y-m-d',
        'time_format' => 'H:i',
        'locale' => 'fa_IR',
        'super_admin' => true,
        'access_api' => true,
    ]);
    $createdErp[] = (int) $unmapped->id;
    $beforeNotes = (int) $db->query('SELECT COUNT(*) FROM notes')->fetchColumn();
    [$status] = $api($unmapped, 'POST', '/legacy-notes', [
        'title' => $tag.' unmapped',
        'body' => 'no',
        'idempotency_key' => $tag.'-unmap-note',
    ]);
    wb_check(in_array($status, [403, 422], true), "unmapped note create returned $status");
    wb_check((int) $db->query('SELECT COUNT(*) FROM notes')->fetchColumn() === $beforeNotes, 'unmapped user created a note');
    [$status] = $api($unmapped, 'POST', '/portal-systems', [
        'portal_key' => $portalKey,
        'username' => $tag.'-unmap',
        'password' => $secret,
        'idempotency_key' => $tag.'-unmap-portal',
    ]);
    wb_check(in_array($status, [403, 422], true), "unmapped portal write returned $status");

    foreach ($fixtureCounts as $code => $count) {
        $code = (string) $code;
        $now = match ($code) {
            'C-100', 'S-200' => (int) $db->query("SELECT COUNT(*) FROM acc_parties WHERE code=".$db->quote($code))->fetchColumn(),
            'SKU-1' => (int) $db->query("SELECT COUNT(*) FROM acc_items WHERE code='SKU-1'")->fetchColumn(),
            'WH-1' => (int) $db->query("SELECT COUNT(*) FROM acc_warehouses WHERE code='WH-1'")->fetchColumn(),
            'INV-1' => (int) $db->query("SELECT COUNT(*) FROM acc_sales_docs WHERE document_no='INV-1'")->fetchColumn(),
            'BNK-1' => (int) $db->query("SELECT COUNT(*) FROM acc_cash_accounts WHERE code='BNK-1'")->fetchColumn(),
            'CHK-100' => (int) $db->query("SELECT COUNT(*) FROM acc_checks WHERE check_no='CHK-100'")->fetchColumn(),
            default => (int) $db->query("SELECT COUNT(*) FROM acc_accounts WHERE code=".$db->quote($code))->fetchColumn(),
        };
        wb_check($now === $count, $code.' fixture changed');
    }

    if ($prior && (int) $prior['id'] === $portalId) {
        $db->prepare('UPDATE portal_credentials SET username=?, password_enc=?, notes=? WHERE id=?')
            ->execute([$prior['username'], $prior['password_enc'], $prior['notes'], $portalId]);
    }

    $cleanup();
    $GLOBALS['wb_cleanup'] = null;
    echo "SHELL_WORKBENCH_SECRETS=PASS; portal={$portalId}; note={$noteIds[0]}; phone={$phoneIds[0]}; library={$libraryIds[0]}\n";
} catch (Throwable $e) {
    wb_fail($e->getMessage());
}
