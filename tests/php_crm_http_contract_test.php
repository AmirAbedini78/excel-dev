<?php
/**
 * PartyCrm writes through the ErpSmart shell HTTP endpoints.
 * Confirms create, stage move and complete stay on excel-dev CRM tables
 * and do not write ErpSmart Deals or Contacts. Removes tagged rows afterwards.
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

function crm_check(bool $ok, string $msg): void
{
    if (! $ok) {
        throw new RuntimeException($msg);
    }
}

crm_check(SorForms::boot(), 'root kernel unavailable');
$db = pdo();
if ((string) $db->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    fwrite(STDERR, "SKIP: requires the local exceldev_sor database\n");
    exit(1);
}

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
$binding = collect(app(Modules\AiBridge\Services\RootAppGateway::class)->bindings((int) $admin->id))->where('usable', true);
crm_check($binding->count() === 1, 'exactly one usable binding is required');
$scope = $binding->first();
$wid = (int) $scope['workspace_id'];
$cid = (int) $scope['company_id'];
$uid = (int) $scope['excel_user_id'];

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

    return [$response->getStatusCode(), json_decode((string) $response->getContent(), true) ?: []];
};
$one = function (string $sql, array $args = []) use ($db) {
    $st = $db->prepare($sql);
    $st->execute($args);

    return $st->fetchColumn();
};

$tag = 'CRM'.strtoupper(bin2hex(random_bytes(3)));
$dealsBefore = (int) DB::table('deals')->count();
$contactsBefore = (int) DB::table('contacts')->count();
$failure = null;
$oppId = 0;
$actId = 0;
$foreignOpp = 0;

try {
    $partyId = (int) $one("SELECT id FROM acc_parties WHERE workspace_id=? AND company_id=? AND code='C-100' AND active=1 LIMIT 1", [$wid, $cid]);
    crm_check($partyId > 0, 'seed party C-100 is required');

    [$status, $body] = $api($admin, 'POST', '/crm-opportunities', [
        'party_id' => $partyId,
        'title' => "$tag opportunity",
        'stage' => 'qualification',
        'amount_irr' => 1000,
        'probability' => 20,
        'notes' => $tag,
        'idempotency_key' => "$tag-opp",
    ]);
    crm_check($status < 300 && ! empty($body['id']), 'opportunity create failed: '.json_encode($body, JSON_UNESCAPED_UNICODE));
    $oppId = (int) $body['id'];
    crm_check((int) $one('SELECT company_id FROM crm_opportunities WHERE id=?', [$oppId]) === $cid, 'opportunity stored outside company scope');
    crm_check($one('SELECT stage FROM crm_opportunities WHERE id=?', [$oppId]) === 'qualification', 'opportunity stage mismatch');

    [$status, $moveBody] = $api($admin, 'POST', '/crm-opportunities/actions/sor-crm-move/run', [
        'ids' => [$oppId],
        'stage' => 'proposal',
    ]);
    crm_check($status < 300, 'opportunity stage move failed: '.json_encode($moveBody, JSON_UNESCAPED_UNICODE));
    crm_check($one('SELECT stage FROM crm_opportunities WHERE id=?', [$oppId]) === 'proposal', 'stage was not moved');
    crm_check($one('SELECT status FROM crm_opportunities WHERE id=?', [$oppId]) === 'open', 'moved opportunity is not open');

    [$status, $actBody] = $api($admin, 'POST', '/crm-activities', [
        'party_id' => $partyId,
        'activity_type' => 'task',
        'subject' => "$tag followup",
        'activity_date' => date('Y-m-d'),
        'notes' => $tag,
        'idempotency_key' => "$tag-act",
    ]);
    crm_check($status < 300 && ! empty($actBody['id']), 'activity create failed: '.json_encode($actBody, JSON_UNESCAPED_UNICODE));
    $actId = (int) $actBody['id'];
    [$status, $doneBody] = $api($admin, 'POST', '/crm-activities/actions/sor-crm-complete/run', [
        'ids' => [$actId],
    ]);
    crm_check($status < 300, 'activity complete failed: '.json_encode($doneBody, JSON_UNESCAPED_UNICODE));
    crm_check($one('SELECT status FROM crm_activities WHERE id=?', [$actId]) === 'completed', 'activity was not completed');

    crm_check((int) DB::table('deals')->count() === $dealsBefore, 'PartyCrm write created an ErpSmart Deal');
    crm_check((int) DB::table('contacts')->count() === $contactsBefore, 'PartyCrm write created an ErpSmart Contact');
    crm_check((int) $one('SELECT COUNT(*) FROM crm_opportunities WHERE notes=? AND id=?', [$tag, $oppId]) === 1, 'opportunity left the excel-dev CRM table');

    $limited = clone $admin;
    $limited->forceFill(['super_admin' => false]);
    [$status] = $api($limited, 'POST', '/crm-opportunities', [
        'party_id' => $partyId,
        'title' => "$tag denied",
        'stage' => 'qualification',
        'idempotency_key' => "$tag-deny",
    ]);
    crm_check($status === 403, "user without Spatie permission returned $status");
    [$status] = $api($limited, 'POST', '/crm-opportunities/actions/sor-crm-move/run', [
        'ids' => [$oppId],
        'stage' => 'negotiation',
    ]);
    crm_check($one('SELECT stage FROM crm_opportunities WHERE id=?', [$oppId]) === 'proposal', "permission denial moved the opportunity, HTTP $status");

    Tenant::bindServiceContext($wid, ['crm.view'], $uid);
    try {
        ShellFormDomain::save('draft', 'crm_opportunity', $wid, $cid, $uid, ['party_id' => $partyId, 'title' => "$tag root", 'stage' => 'qualification'], null, "$tag-root");
        throw new RuntimeException('root permission denial did not fire');
    } catch (RuntimeException $e) {
        crm_check($e->getMessage() === 'permission_denied', 'unexpected root denial '.$e->getMessage());
    }
    try {
        ShellFormDomain::action('crm.move', '', $wid, $cid, $uid, $oppId, ['stage' => 'negotiation']);
        throw new RuntimeException('root move denial did not fire');
    } catch (RuntimeException $e) {
        crm_check($e->getMessage() === 'permission_denied', 'unexpected root move denial '.$e->getMessage());
    }
    InProcessKernel::clearScope();

    $otherCid = (int) $one('SELECT id FROM companies WHERE workspace_id=? AND id<>? AND active=1 ORDER BY id LIMIT 1', [$wid, $cid]);
    crm_check($otherCid > 0, 'a second company is required');
    $foreignParty = (int) $one('SELECT id FROM acc_parties WHERE workspace_id=? AND company_id=? AND active=1 ORDER BY id LIMIT 1', [$wid, $otherCid]);
    if ($foreignParty < 1) {
        $foreignParty = ShellFormSupport::insert('acc_parties', [
            'workspace_id' => $wid, 'company_id' => $otherCid, 'code' => $tag, 'name' => "$tag foreign", 'party_type' => 'customer', 'active' => 1,
        ]);
    }
    $foreignOpp = ShellFormSupport::insert('crm_opportunities', [
        'workspace_id' => $wid, 'company_id' => $otherCid, 'opportunity_no' => $tag.'-X', 'party_id' => $foreignParty,
        'title' => "$tag foreign", 'stage' => 'qualification', 'status' => 'open', 'amount_irr' => 0, 'probability' => 10, 'notes' => $tag,
    ]);
    [$status] = $api($admin, 'POST', '/crm-opportunities/actions/sor-crm-move/run', [
        'ids' => [$foreignOpp],
        'stage' => 'won',
    ]);
    crm_check($one('SELECT stage FROM crm_opportunities WHERE id=?', [$foreignOpp]) === 'qualification', "cross-company move wrote a foreign opportunity, HTTP $status");
    Tenant::bindServiceContext($wid, ['crm.manage'], $uid);
    try {
        ShellFormDomain::action('crm.move', '', $wid, $cid, $uid, $foreignOpp, ['stage' => 'won']);
        throw new RuntimeException('cross-company move was allowed');
    } catch (RuntimeException $e) {
        crm_check(str_contains($e->getMessage(), 'پیدا نشد') || $e->getMessage() === 'record_not_in_scope', 'unexpected cross-company error '.$e->getMessage());
    }
    InProcessKernel::clearScope();
    crm_check($one('SELECT stage FROM crm_opportunities WHERE id=?', [$foreignOpp]) === 'qualification', 'foreign opportunity changed');
    crm_check((int) DB::table('deals')->count() === $dealsBefore, 'cleanup-sensitive Deal count changed');
    crm_check((int) DB::table('contacts')->count() === $contactsBefore, 'cleanup-sensitive Contact count changed');
} catch (Throwable $e) {
    $failure = $e->getMessage().' @'.$e->getFile().':'.$e->getLine();
} finally {
    InProcessKernel::clearScope();
    if ($actId > 0) {
        $db->prepare('DELETE FROM crm_activities WHERE id=?')->execute([$actId]);
    }
    if ($oppId > 0) {
        $db->prepare('DELETE FROM crm_opportunities WHERE id=?')->execute([$oppId]);
    }
    if ($foreignOpp > 0) {
        $db->prepare('DELETE FROM crm_opportunities WHERE id=? AND notes=?')->execute([$foreignOpp, $tag]);
    }
    $db->prepare('DELETE FROM crm_activities WHERE workspace_id=? AND notes=?')->execute([$wid, $tag]);
    $db->prepare('DELETE FROM crm_opportunities WHERE workspace_id=? AND notes=?')->execute([$wid, $tag]);
    $db->prepare('DELETE FROM acc_parties WHERE workspace_id=? AND code=?')->execute([$wid, $tag]);
    $db->prepare('DELETE FROM shell_form_writes WHERE workspace_id=? AND idempotency_key LIKE ?')->execute([$wid, "$tag-%"]);
}

if ($failure !== null) {
    fwrite(STDERR, "FAIL: $failure\n");
    exit(1);
}
echo "CRM HTTP CONTRACT TEST: PASS\n";
