<?php
/**
 * Native SoR form and draft writes through the ErpSmart resource API.
 * Runs only against the local exceldev_sor database and removes every tagged row it creates.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Modules\AiBridge\Resources\SorReadResource;
use Modules\AiBridge\Support\SorForms;
use Modules\AiBridge\Support\SorModel;
use Modules\AiBridge\Support\SorWriter;
use Modules\Core\Facades\Innoclapps;
use Modules\Users\Models\User;

function fw_check(bool $ok, string $msg): void
{
    if (! $ok) {
        throw new RuntimeException($msg);
    }
}

function fw_expect(string $code, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        fw_check(str_contains($e->getMessage(), $code), "expected $code, got ".$e->getMessage());

        return;
    }
    throw new RuntimeException("expected $code");
}

fw_check(SorForms::boot(), 'root kernel unavailable');
$db = pdo();
if ((string) $db->query('SELECT DATABASE()')->fetchColumn() !== 'exceldev_sor') {
    fwrite(STDERR, "SKIP: requires the local exceldev_sor database\n");
    exit(1);
}

// Unmapped actors see nothing, and no SoR query relies on the SaaS tenant column.
foreach (Innoclapps::registeredResources() as $r) {
    if (! $r instanceof SorReadResource) {
        continue;
    }
    $model = new $r::$model;
    $sql = $model->newQuery()->toSql();
    fw_check($model instanceof SorModel && str_contains($sql, '1 = 0'), $r::name().' is not fail-closed');
}

RateLimiter::for('api', fn () => Limit::none());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
$binding = collect(app(Modules\AiBridge\Services\RootAppGateway::class)->bindings((int) $admin->id))->where('usable', true);
fw_check($binding->count() === 1, 'exactly one usable binding is required');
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

$tag = 'FWT'.strtoupper(bin2hex(random_bytes(3)));
$auditStart = (int) $one('SELECT COALESCE(MAX(id),0) FROM audit_logs');
$ledger = fn () => [
    (int) $one('SELECT COUNT(*) FROM acc_vouchers WHERE workspace_id=? AND company_id=?', [$wid, $cid]),
    (int) $one('SELECT COUNT(*) FROM acc_cash_transactions WHERE workspace_id=? AND company_id=?', [$wid, $cid]),
];
$before = $ledger();
$failure = null;
$existingProfile = 0;
$originalTradeName = '';
$originalActivity = '';

try {
    foreach (Innoclapps::registeredResources() as $r) {
        if ($r instanceof SorReadResource) {
            $app['auth']->guard('web')->setUser($admin);
            $sql = (new $r::$model)->newQuery()->toSql();
            fw_check(str_contains($sql, 'workspace_id') && ! str_contains($sql, 'tenant_id'), $r::name().' is not workspace scoped');
        }
    }

    $party = ['code' => $tag, 'name' => "$tag party", 'party_type' => 'customer', 'idempotency_key' => "$tag-party"];
    [$status, $body] = $api($admin, 'POST', '/parties', $party);
    fw_check($status < 300 && ! empty($body['id']), 'party create failed: '.json_encode($body, JSON_UNESCAPED_UNICODE));
    $partyId = (int) $body['id'];
    fw_check((int) $one('SELECT company_id FROM acc_parties WHERE id=?', [$partyId]) === $cid, 'party stored outside scope');

    [$status, $again] = $api($admin, 'POST', '/parties', $party);
    fw_check($status < 300 && (int) ($again['id'] ?? 0) === $partyId, 'replayed create was not idempotent');
    [$status] = $api($admin, 'POST', '/parties', ['name' => "$tag other"] + $party);
    fw_check($status === 422, "conflicting replay returned $status");

    [$status, $body] = $api($admin, 'PUT', "/parties/$partyId", ['name' => "$tag edited"]);
    fw_check($status < 300 && $one('SELECT name FROM acc_parties WHERE id=?', [$partyId]) === "$tag edited", 'party update failed');

    [$status] = $api($admin, 'POST', '/parties', ['cf_unregistered' => 'x', 'idempotency_key' => "$tag-cf"] + $party);
    fw_check($status === 422, "unregistered custom field returned $status");

    [$status, $body] = $api($admin, 'POST', '/items', ['code' => $tag, 'name' => "$tag item", 'item_type' => 'goods', 'idempotency_key' => "$tag-item"]);
    fw_check($status < 300 && ! empty($body['id']), 'item create failed: '.json_encode($body, JSON_UNESCAPED_UNICODE));
    $itemId = (int) $body['id'];

    $draft = [
        'party_id' => $partyId,
        'document_date' => date('Y-m-d'),
        'notes' => $tag,
        'lines' => [['item_id' => $itemId, 'quantity' => 2, 'unit_price' => 100]],
        'idempotency_key' => "$tag-sale",
    ];
    [$status, $body] = $api($admin, 'POST', '/sales-docs', $draft);
    fw_check($status < 300 && ! empty($body['id']), 'sales draft failed: '.json_encode($body, JSON_UNESCAPED_UNICODE));
    $saleId = (int) $body['id'];
    fw_check($one('SELECT workflow_status FROM acc_sales_docs WHERE id=?', [$saleId]) === 'draft', 'sales document is not a draft');
    [$status] = $api($admin, 'PUT', "/sales-docs/$saleId", ['workflow_status' => 'posted']);
    fw_check($status === 403, "sales update returned $status");
    fw_check($ledger() === $before, 'draft creation touched GL or cash');

    [$status, $supplierBody] = $api($admin, 'POST', '/parties', ['code' => $tag.'S', 'name' => "$tag supplier", 'party_type' => 'supplier', 'idempotency_key' => "$tag-sup"]);
    fw_check($status < 300 && ! empty($supplierBody['id']), 'supplier create failed: '.json_encode($supplierBody, JSON_UNESCAPED_UNICODE));
    $supplierId = (int) $supplierBody['id'];
    [$status, $poBody] = $api($admin, 'POST', '/purchase-docs', [
        'party_id' => $supplierId, 'document_date' => date('Y-m-d'), 'doc_type' => 'purchase_order_goods',
        'notes' => $tag, 'lines' => [['item_id' => $itemId, 'quantity' => 1, 'unit_price' => 500]],
        'idempotency_key' => "$tag-po",
    ]);
    fw_check($status < 300 && ! empty($poBody['id']), 'purchase order draft failed: '.json_encode($poBody, JSON_UNESCAPED_UNICODE));
    $poId = (int) $poBody['id'];
    [$status, $caseBody] = $api($admin, 'POST', '/trade-cases', [
        'purchase_doc_id' => $poId, 'incoterm' => 'FOB', 'currency_code' => 'IRR', 'fx_rate_to_irr' => 1,
        'notes' => $tag, 'idempotency_key' => "$tag-case",
    ]);
    fw_check($status < 300 && ! empty($caseBody['id']), 'trade case create failed: '.json_encode($caseBody, JSON_UNESCAPED_UNICODE));
    $caseId = (int) $caseBody['id'];
    [$status, $shipBody] = $api($admin, 'POST', '/trade-shipments', [
        'trade_case_id' => $caseId, 'shipment_no' => $tag, 'mode' => 'sea', 'status' => 'planned',
        'idempotency_key' => "$tag-shp",
    ]);
    fw_check($status < 300 && ! empty($shipBody['id']), 'trade shipment create failed: '.json_encode($shipBody, JSON_UNESCAPED_UNICODE));
    $shipId = (int) $shipBody['id'];
    [$status] = $api($admin, 'PUT', "/trade-shipments/$shipId", ['status' => 'booked']);
    fw_check($status === 403, "trade shipment update returned $status");
    [$status, $costBody] = $api($admin, 'POST', '/trade-costs', [
        'trade_case_id' => $caseId, 'shipment_id' => $shipId, 'cost_type' => 'freight', 'basis' => 'estimated',
        'amount' => 1000, 'currency_code' => 'IRR', 'fx_rate_to_irr' => 1, 'idempotency_key' => "$tag-cst",
    ]);
    fw_check($status < 300 && ! empty($costBody['id']), 'trade cost create failed: '.json_encode($costBody, JSON_UNESCAPED_UNICODE));
    [$status, $mileBody] = $api($admin, 'POST', '/trade-milestones', [
        'trade_case_id' => $caseId, 'shipment_id' => $shipId, 'milestone_type' => 'booking',
        'planned_date' => date('Y-m-d'), 'idempotency_key' => "$tag-mil",
    ]);
    fw_check($status < 300 && ! empty($mileBody['id']), 'trade milestone create failed: '.json_encode($mileBody, JSON_UNESCAPED_UNICODE));
    fw_check($ledger() === $before, 'trade operational writes touched GL or cash');
    fw_check((int) $one('SELECT COUNT(*) FROM acc_trade_shipments WHERE id=? AND trade_case_id=?', [$shipId, $caseId]) === 1, 'shipment not stored on the trade case');

    [$status, $clearBody] = $api($admin, 'POST', '/trade-cases/actions/sor-trade-clearance/run', [
        'ids' => [$caseId],
        'customs_declaration_no' => $tag,
        'customs_office' => 'بندرعباس',
        'clearance_status' => 'docs_pending',
        'customs_entry_date' => date('Y-m-d'),
    ]);
    fw_check($status < 300, 'trade clearance update failed: '.json_encode($clearBody, JSON_UNESCAPED_UNICODE));
    fw_check($one('SELECT clearance_status FROM acc_trade_cases WHERE id=?', [$caseId]) === 'docs_pending', 'clearance status was not saved');
    fw_check($one('SELECT customs_declaration_no FROM acc_trade_cases WHERE id=?', [$caseId]) === $tag, 'customs declaration was not saved');
    fw_check($one('SELECT status FROM acc_trade_cases WHERE id=?', [$caseId]) === 'customs', 'clearance update did not move the case into customs');
    fw_check($ledger() === $before, 'clearance metadata update touched GL or cash');
    [$status] = $api($admin, 'PUT', "/trade-cases/$caseId", ['clearance_status' => 'released']);
    fw_check($status === 403, "generic trade case PUT returned $status");

    [$status, $bomBody] = $api($admin, 'POST', '/acc-boms', [
        'code' => $tag, 'name' => "$tag industrial bom", 'product_item_id' => $itemId, 'output_qty' => 1,
        'lines' => [['material_item_id' => $itemId, 'quantity' => 2, 'waste_percent' => 0, 'stage_no' => 1]],
        'idempotency_key' => "$tag-ibom",
    ]);
    fw_check($status < 300 && ! empty($bomBody['id']), 'industrial bom create failed: '.json_encode($bomBody, JSON_UNESCAPED_UNICODE));
    $industrialBomId = (int) $bomBody['id'];
    [$status] = $api($admin, 'PUT', "/acc-boms/$industrialBomId", ['name' => 'hijack']);
    fw_check($status === 403, "industrial bom update returned $status");
    [$status, $orderBody] = $api($admin, 'POST', '/acc-production-orders', [
        'order_no' => $tag, 'product_item_id' => $itemId, 'bom_id' => $industrialBomId,
        'planned_qty' => 2, 'status' => 'planned', 'material_cost' => 10, 'labor_cost' => 5,
        'idempotency_key' => "$tag-iord",
    ]);
    fw_check($status < 300 && ! empty($orderBody['id']), 'industrial production order create failed: '.json_encode($orderBody, JSON_UNESCAPED_UNICODE));
    fw_check((float) $one('SELECT actual_total_cost FROM acc_production_orders WHERE id=?', [(int) $orderBody['id']]) === 15.0, 'industrial order cost total mismatch');
    fw_check($ledger() === $before, 'industrial accounting writes touched GL or cash');
    fw_check((int) $one('SELECT COUNT(*) FROM erp_production_boms WHERE workspace_id=? AND code=?', [$wid, $tag]) === 0, 'industrial bom was written onto the manufacturing SoR');

    [$status] = $api($admin, 'POST', '/cash-transactions', ['idempotency_key' => "$tag-cash"]);
    fw_check($status === 403, "read-only cash transaction create returned $status");

    $existingProfile = (int) $one('SELECT id FROM acc_company_profiles WHERE workspace_id=? AND company_id=?', [$wid, $cid]);
    $originalTradeName = $existingProfile > 0 ? (string) $one('SELECT trade_name FROM acc_company_profiles WHERE id=?', [$existingProfile]) : '';
    $originalActivity = $existingProfile > 0 ? (string) $one('SELECT activity_type FROM acc_company_profiles WHERE id=?', [$existingProfile]) : '';
    $profilePayload = ['trade_name' => "$tag profile", 'activity_type' => 'بازرگانی', 'idempotency_key' => "$tag-profile"];
    if ($existingProfile > 0) {
        [$status, $body] = $api($admin, 'PUT', "/company-profiles/$existingProfile", $profilePayload);
        fw_check($status < 300 && $one('SELECT trade_name FROM acc_company_profiles WHERE id=?', [$existingProfile]) === "$tag profile", 'company profile update failed: '.json_encode($body, JSON_UNESCAPED_UNICODE));
    } else {
        [$status, $body] = $api($admin, 'POST', '/company-profiles', $profilePayload);
        fw_check($status < 300 && ! empty($body['id']), 'company profile create failed: '.json_encode($body, JSON_UNESCAPED_UNICODE));
        $existingProfile = (int) $body['id'];
        $originalTradeName = null;
    }

    // ErpSmart permission denial with the same mapped actor.
    $limited = clone $admin;
    $limited->forceFill(['super_admin' => false]);
    [$status] = $api($limited, 'POST', '/parties', ['idempotency_key' => "$tag-deny"] + $party);
    fw_check($status === 403, "user without Spatie permission returned $status");
    [$status] = $api($limited, 'POST', '/trade-cases/actions/sor-trade-clearance/run', [
        'ids' => [$caseId],
        'clearance_status' => 'hold',
    ]);
    fw_check(in_array($status, [403, 200], true) && $one('SELECT clearance_status FROM acc_trade_cases WHERE id=?', [$caseId]) === 'docs_pending', "clearance permission denial changed status, HTTP $status");

    // Root role permission denial.
    Tenant::bindServiceContext($wid, ['accounting.master.view', 'sales.view'], $uid);
    fw_expect('permission_denied', fn () => ShellFormDomain::save('master', 'parties', $wid, $cid, $uid, $party, null, "$tag-root"));
    fw_expect('permission_denied', fn () => ShellFormDomain::save('draft', 'sales', $wid, $cid, $uid, $draft, null, "$tag-root2"));
    fw_expect('permission_denied', fn () => ShellFormDomain::action('trade.clearance', '', $wid, $cid, $uid, $caseId, ['clearance_status' => 'hold']));
    InProcessKernel::clearScope();

    // Cross-company denial.
    $otherCid = (int) $one('SELECT id FROM companies WHERE workspace_id=? AND id<>? AND active=1 ORDER BY id LIMIT 1', [$wid, $cid]);
    fw_check($otherCid > 0, 'a second company is required');
    $foreign = ShellFormSupport::insert('acc_parties', ['workspace_id' => $wid, 'company_id' => $otherCid, 'code' => $tag, 'name' => "$tag foreign", 'active' => 1]);
    [$status] = $api($admin, 'PUT', "/parties/$foreign", ['name' => 'hijack']);
    fw_check(in_array($status, [403, 404], true), "cross-company update returned $status");
    $foreignCase = (int) $one('SELECT id FROM acc_trade_cases WHERE workspace_id=? AND company_id=? ORDER BY id LIMIT 1', [$wid, $otherCid]);
    if ($foreignCase < 1) {
        $foreignPo = ShellFormSupport::insert('acc_purchase_docs', [
            'workspace_id' => $wid, 'company_id' => $otherCid, 'party_id' => $foreign, 'document_no' => $tag.'-XPO',
            'document_date' => date('Y-m-d'), 'doc_type' => 'purchase_order_goods', 'workflow_status' => 'draft',
            'net_total' => 0, 'notes' => $tag,
        ]);
        $foreignCase = ShellFormSupport::insert('acc_trade_cases', [
            'workspace_id' => $wid, 'company_id' => $otherCid, 'case_no' => $tag.'-X', 'purchase_doc_id' => $foreignPo,
            'supplier_id' => $foreign, 'incoterm' => 'FOB', 'currency_code' => 'IRR', 'fx_rate_to_irr' => 1,
            'status' => 'planning', 'clearance_status' => 'not_started', 'notes' => $tag,
        ]);
    }
    $foreignClearance = (string) $one('SELECT clearance_status FROM acc_trade_cases WHERE id=?', [$foreignCase]);
    [$status] = $api($admin, 'POST', '/trade-cases/actions/sor-trade-clearance/run', [
        'ids' => [$foreignCase],
        'clearance_status' => 'hold',
    ]);
    fw_check($one('SELECT clearance_status FROM acc_trade_cases WHERE id=?', [$foreignCase]) === $foreignClearance, "cross-company clearance wrote foreign case, HTTP $status");
    Tenant::bindServiceContext($wid, ['trade.manage'], $uid);
    fw_expect('trade_entity_not_owned', fn () => ShellFormDomain::action('trade.clearance', '', $wid, $cid, $uid, $foreignCase, ['clearance_status' => 'hold']));
    InProcessKernel::clearScope();
    [$status] = $api($admin, 'POST', '/sales-docs', ['party_id' => $foreign, 'idempotency_key' => "$tag-x"] + $draft);
    fw_check($status === 422, "cross-company draft reference returned $status");
    Tenant::bindServiceContext($wid, ['accounting.master.manage'], $uid);
    fw_expect('record_not_in_scope', fn () => ShellFormDomain::save('master', 'parties', $wid, $cid, $uid, ['name' => 'hijack'], $foreign, ''));
    fw_expect('record_not_in_scope', fn () => ShellFormDomain::delete('master', 'parties', $wid, $cid, $uid, $foreign));
    InProcessKernel::clearScope();
    fw_check($one('SELECT name FROM acc_parties WHERE id=?', [$foreign]) === "$tag foreign", 'foreign party changed');

    [$status] = $api($admin, 'DELETE', "/parties/$partyId");
    fw_check($status < 300 && (int) $one('SELECT active FROM acc_parties WHERE id=?', [$partyId]) === 0, 'party archive failed');
    fw_check(! SorWriter::can('accounting.master.manage', new User), 'anonymous writer allowed');
} catch (Throwable $e) {
    $failure = $e->getMessage().' @'.$e->getFile().':'.$e->getLine();
} finally {
    $db->prepare('DELETE m FROM acc_trade_milestones m JOIN acc_trade_cases c ON c.id=m.trade_case_id WHERE c.workspace_id=? AND c.notes=?')->execute([$wid, $tag]);
    $db->prepare('DELETE t FROM acc_trade_costs t JOIN acc_trade_cases c ON c.id=t.trade_case_id WHERE c.workspace_id=? AND c.notes=?')->execute([$wid, $tag]);
    $db->prepare('DELETE s FROM acc_trade_shipments s JOIN acc_trade_cases c ON c.id=s.trade_case_id WHERE c.workspace_id=? AND c.notes=?')->execute([$wid, $tag]);
    $db->prepare('DELETE FROM acc_trade_cases WHERE workspace_id=? AND notes=?')->execute([$wid, $tag]);
    $db->prepare('DELETE FROM acc_production_orders WHERE workspace_id=? AND order_no=?')->execute([$wid, $tag]);
    $db->prepare('DELETE l FROM acc_bom_lines l JOIN acc_boms b ON b.id=l.bom_id WHERE b.workspace_id=? AND b.code=?')->execute([$wid, $tag]);
    $db->prepare('DELETE FROM acc_boms WHERE workspace_id=? AND code=?')->execute([$wid, $tag]);
    $db->prepare('DELETE l FROM acc_purchase_lines l JOIN acc_purchase_docs d ON d.id=l.purchase_doc_id WHERE d.workspace_id=? AND d.notes=?')->execute([$wid, $tag]);
    $db->prepare('DELETE FROM acc_purchase_docs WHERE workspace_id=? AND notes=?')->execute([$wid, $tag]);
    $db->prepare('DELETE l FROM acc_sales_lines l JOIN acc_sales_docs d ON d.id=l.sales_doc_id WHERE d.workspace_id=? AND d.notes=?')->execute([$wid, $tag]);
    $db->prepare('DELETE FROM acc_sales_docs WHERE workspace_id=? AND notes=?')->execute([$wid, $tag]);
    $db->prepare('DELETE FROM acc_items WHERE workspace_id=? AND code=?')->execute([$wid, $tag]);
    $db->prepare('DELETE FROM acc_parties WHERE workspace_id=? AND (code=? OR code=?)')->execute([$wid, $tag, $tag.'S']);
    $db->prepare('DELETE FROM shell_form_writes WHERE workspace_id=? AND idempotency_key LIKE ?')->execute([$wid, "$tag-%"]);
    $db->prepare("DELETE FROM audit_logs WHERE workspace_id=? AND id>? AND action LIKE 'shell.%'")->execute([$wid, $auditStart]);
    if (isset($existingProfile) && $existingProfile > 0) {
        if ($originalTradeName === null) {
            $db->prepare('DELETE FROM acc_company_profiles WHERE id=? AND workspace_id=? AND company_id=?')->execute([$existingProfile, $wid, $cid]);
        } else {
            $db->prepare('UPDATE acc_company_profiles SET trade_name=?, activity_type=? WHERE id=?')->execute([$originalTradeName, $originalActivity, $existingProfile]);
        }
    }
}

if ($failure !== null) {
    fwrite(STDERR, "FAIL: $failure\n");
    exit(1);
}
echo "SOR FORM WRITES TEST: PASS\n";
