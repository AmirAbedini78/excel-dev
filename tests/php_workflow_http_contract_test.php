<?php
/**
 * Workflow writes through the ErpSmart shell HTTP endpoints.
 * Temporarily enables the workflows module, then restores the previous flag.
 * Removes every tagged definition, step, case and event it creates.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Modules\AiBridge\Support\SorForms;
use Modules\Users\Models\User;

function wf_check(bool $ok, string $msg): void
{
    if (! $ok) {
        throw new RuntimeException($msg);
    }
}

wf_check(SorForms::boot(), 'root kernel unavailable');
$db = pdo();
if ((string) $db->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    fwrite(STDERR, "SKIP: requires the local exceldev_sor database\n");
    exit(1);
}

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
$binding = collect(app(Modules\AiBridge\Services\RootAppGateway::class)->bindings((int) $admin->id))->where('usable', true);
wf_check($binding->count() === 1, 'exactly one usable binding is required');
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

$tag = 'WFT'.strtoupper(bin2hex(random_bytes(3)));
$moduleRow = $db->prepare('SELECT enabled, updated_by FROM workspace_modules WHERE workspace_id=? AND module_key=? LIMIT 1');
$moduleRow->execute([$wid, 'workflows']);
$moduleBefore = $moduleRow->fetch() ?: ['enabled' => 0, 'updated_by' => null];
$failure = null;
$approverId = 0;
$defId = 0;
$caseId = 0;
$foreignDef = 0;

try {
    $db->prepare('UPDATE workspace_modules SET enabled=1, updated_at=NOW() WHERE workspace_id=? AND module_key=?')->execute([$wid, 'workflows']);

    [$status, $body] = $api($admin, 'POST', '/workflow-definitions', [
        'code' => $tag,
        'title' => "$tag process",
        'category' => 'other',
        'description' => $tag,
        'idempotency_key' => "$tag-def",
    ]);
    wf_check($status < 300 && ! empty($body['id']), 'workflow definition create failed: '.json_encode($body, JSON_UNESCAPED_UNICODE));
    $defId = (int) $body['id'];
    wf_check((int) $one('SELECT company_id FROM erp_workflow_definitions WHERE id=?', [$defId]) === $cid, 'definition stored outside company scope');
    wf_check($one('SELECT status FROM erp_workflow_definitions WHERE id=?', [$defId]) === 'draft', 'definition is not a draft');

    [$status, $stepBody] = $api($admin, 'POST', '/workflow-definitions/actions/sor-wf-step/run', [
        'ids' => [$defId],
        'title' => "$tag step",
        'due_hours' => 24,
        'requires_note' => '0',
    ]);
    wf_check($status < 300, 'workflow step save failed: '.json_encode($stepBody, JSON_UNESCAPED_UNICODE));
    wf_check((int) $one('SELECT COUNT(*) FROM erp_workflow_steps WHERE definition_id=? AND workspace_id=? AND company_id=?', [$defId, $wid, $cid]) === 1, 'step was not saved on the definition');

    [$status, $actBody] = $api($admin, 'POST', '/workflow-definitions/actions/sor-wf-activate/run', [
        'ids' => [$defId],
    ]);
    wf_check($status < 300, 'workflow activation failed: '.json_encode($actBody, JSON_UNESCAPED_UNICODE));
    wf_check($one('SELECT status FROM erp_workflow_definitions WHERE id=?', [$defId]) === 'active', 'definition was not activated');

    [$status, $openBody] = $api($admin, 'POST', '/workflow-definitions/actions/sor-wf-open/run', [
        'ids' => [$defId],
        'code' => $tag.'C',
        'title' => "$tag case",
        'description' => $tag,
    ]);
    wf_check($status < 300, 'workflow case open failed: '.json_encode($openBody, JSON_UNESCAPED_UNICODE));
    $caseId = (int) $one('SELECT id FROM erp_workflow_cases WHERE workspace_id=? AND company_id=? AND code=?', [$wid, $cid, $tag.'C']);
    wf_check($caseId > 0, 'opened case was not stored');
    wf_check($one('SELECT status FROM erp_workflow_cases WHERE id=?', [$caseId]) === 'open', 'case is not open');

    $revision = (int) $one('SELECT revision FROM erp_workflow_cases WHERE id=?', [$caseId]);
    [$status, $denyOwn] = $api($admin, 'POST', '/workflow-cases/actions/sor-wf-approve/run', [
        'ids' => [$caseId],
        'note' => 'ثبت‌کننده',
    ]);
    wf_check($one('SELECT status FROM erp_workflow_cases WHERE id=?', [$caseId]) === 'open', "opener approve closed the case, HTTP $status ".json_encode($denyOwn, JSON_UNESCAPED_UNICODE));

    $db->prepare("INSERT INTO users (name,email,password_hash,role,status,created_at,updated_at,is_platform_admin) VALUES (?,?,?,'accountant','active',NOW(),NOW(),0)")
        ->execute(["$tag approver", strtolower($tag).'@example.test', password_hash('unused', PASSWORD_DEFAULT)]);
    $approverId = (int) $db->lastInsertId();
    $roleId = (int) $one("SELECT id FROM workspace_roles WHERE workspace_id=? AND role_key='manager' LIMIT 1", [$wid]);
    wf_check($roleId > 0, 'manager role is required');
    $db->prepare("INSERT INTO workspace_members (workspace_id,user_id,role_id,status,joined_at,created_at,updated_at) VALUES (?,?,?,'active',NOW(),NOW(),NOW())")
        ->execute([$wid, $approverId, $roleId]);

    Tenant::bindServiceContext($wid, ['workflow.approve', 'workflow.view'], $approverId);
    $decided = ShellFormDomain::action('workflow.decide', '', $wid, $cid, $approverId, $caseId, [
        'decision' => 'approve',
        'note' => 'تأیید آزمون',
        'revision' => $revision,
    ]);
    InProcessKernel::clearScope();
    wf_check(($decided['status'] ?? '') === 'approved', 'second actor did not approve the case: '.json_encode($decided, JSON_UNESCAPED_UNICODE));
    wf_check($one('SELECT status FROM erp_workflow_cases WHERE id=?', [$caseId]) === 'approved', 'case status was not approved');
    wf_check((int) $one("SELECT COUNT(*) FROM erp_workflow_events WHERE case_id=? AND action='approve'", [$caseId]) === 1, 'approve event was not recorded');

    $limited = clone $admin;
    $limited->forceFill(['super_admin' => false]);
    [$status] = $api($limited, 'POST', '/workflow-definitions', [
        'code' => $tag.'X',
        'title' => "$tag denied",
        'category' => 'other',
        'idempotency_key' => "$tag-deny",
    ]);
    wf_check($status === 403, "user without Spatie permission returned $status");
    Tenant::bindServiceContext($wid, ['workflow.view'], $uid);
    try {
        ShellFormDomain::save('draft', 'workflow', $wid, $cid, $uid, ['code' => $tag.'R', 'title' => 'denied', 'category' => 'other'], null, "$tag-root");
        throw new RuntimeException('root permission denial did not fire');
    } catch (RuntimeException $e) {
        wf_check($e->getMessage() === 'permission_denied', 'unexpected root denial '.$e->getMessage());
    }
    InProcessKernel::clearScope();

    $otherCid = (int) $one('SELECT id FROM companies WHERE workspace_id=? AND id<>? AND active=1 ORDER BY id LIMIT 1', [$wid, $cid]);
    wf_check($otherCid > 0, 'a second company is required');
    $db->prepare("INSERT INTO erp_workflow_definitions (workspace_id,company_id,code,title,category,template_key,effect_type,description,status,created_by,created_at,updated_at) VALUES (?,?,?,?,?,'','none',?,'draft',?,NOW(),NOW())")
        ->execute([$wid, $otherCid, $tag.'F', "$tag foreign", 'other', $tag, $uid]);
    $foreignDef = (int) $db->lastInsertId();
    [$status] = $api($admin, 'POST', '/workflow-definitions/actions/sor-wf-step/run', [
        'ids' => [$foreignDef],
        'title' => 'hijack',
        'due_hours' => 24,
    ]);
    wf_check((int) $one('SELECT COUNT(*) FROM erp_workflow_steps WHERE definition_id=?', [$foreignDef]) === 0, "cross-company step save wrote a foreign definition, HTTP $status");
    Tenant::bindServiceContext($wid, ['workflow.manage'], $uid);
    try {
        ShellFormDomain::action('workflow.step', '', $wid, $cid, $uid, $foreignDef, ['title' => 'hijack', 'due_hours' => 24]);
        throw new RuntimeException('cross-company step save was allowed');
    } catch (RuntimeException $e) {
        wf_check(str_contains($e->getMessage(), 'پیش‌نویس') || $e->getMessage() === 'record_not_in_scope' || str_contains($e->getMessage(), 'قابل ویرایش'), 'unexpected cross-company error '.$e->getMessage());
    }
    InProcessKernel::clearScope();
    wf_check((int) $one('SELECT COUNT(*) FROM acc_vouchers WHERE workspace_id=? AND company_id=? AND description=?', [$wid, $cid, $tag]) === 0, 'workflow writes touched GL');
} catch (Throwable $e) {
    $failure = $e->getMessage().' @'.$e->getFile().':'.$e->getLine();
} finally {
    InProcessKernel::clearScope();
    if ($caseId > 0) {
        $db->prepare('DELETE FROM erp_workflow_events WHERE case_id=?')->execute([$caseId]);
        $db->prepare('DELETE FROM erp_workflow_cases WHERE id=?')->execute([$caseId]);
    }
    $db->prepare('DELETE FROM erp_workflow_cases WHERE workspace_id=? AND (code=? OR description=?)')->execute([$wid, $tag.'C', $tag]);
    if ($defId > 0) {
        $db->prepare('DELETE FROM erp_workflow_steps WHERE definition_id=?')->execute([$defId]);
        $db->prepare('DELETE FROM erp_workflow_definitions WHERE id=?')->execute([$defId]);
    }
    if ($foreignDef > 0) {
        $db->prepare('DELETE FROM erp_workflow_steps WHERE definition_id=?')->execute([$foreignDef]);
        $db->prepare('DELETE FROM erp_workflow_definitions WHERE id=?')->execute([$foreignDef]);
    }
    $db->prepare('DELETE FROM erp_workflow_definitions WHERE workspace_id=? AND (code LIKE ? OR description=?)')->execute([$wid, $tag.'%', $tag]);
    $db->prepare('DELETE FROM shell_form_writes WHERE workspace_id=? AND idempotency_key LIKE ?')->execute([$wid, "$tag-%"]);
    if ($approverId > 0) {
        $db->prepare('DELETE FROM workspace_members WHERE workspace_id=? AND user_id=?')->execute([$wid, $approverId]);
        $db->prepare('DELETE FROM users WHERE id=? AND email=?')->execute([$approverId, strtolower($tag).'@example.test']);
    }
    $db->prepare('UPDATE workspace_modules SET enabled=?, updated_by=?, updated_at=NOW() WHERE workspace_id=? AND module_key=?')
        ->execute([(int) $moduleBefore['enabled'], $moduleBefore['updated_by'], $wid, 'workflows']);
}

if ($failure !== null) {
    fwrite(STDERR, "FAIL: $failure\n");
    exit(1);
}
echo "WORKFLOW HTTP CONTRACT TEST: PASS\n";
