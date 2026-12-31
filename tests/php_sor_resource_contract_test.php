<?php
/**
 * P18 — SoR resource contract: authorizedToCreate vs capabilities, fieldsCustomizable allowlist, multi-option closed.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function rc_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Modules\AiBridge\Resources\SorReadResource;
use Modules\AiBridge\Support\ShellCompanyScope;
use Modules\AiBridge\Support\SorForms;
use Modules\Core\Facades\Innoclapps;
use Modules\Core\Fields\CustomFieldSchemaTarget;
use Modules\Core\Http\Requests\CustomFieldRequest;
use Modules\MasterData\Resources\Party;
use Modules\Sales\Resources\SalesDoc;
use Modules\Users\Models\User;

if (! SorForms::boot()) {
    rc_fail('root kernel unavailable');
}

$admin = User::query()->where('super_admin', 1)->orderBy('id')->first();
if ($admin === null) {
    rc_fail('super admin user missing');
}

$gateway = app(Modules\AiBridge\Services\RootAppGateway::class);
$binding = collect($gateway->bindings((int) $admin->id))->where('usable', true)->first();
if ($binding === null) {
    rc_fail('mapped super admin binding required');
}

$partyResource = Innoclapps::resourceByName('parties');
$salesResource = Innoclapps::resourceByName('sales-docs');
if (! $partyResource instanceof Party || ! $salesResource instanceof SalesDoc) {
    rc_fail('expected SoR resources');
}

$partyMeta = $partyResource->jsonSerialize();
$salesMeta = $salesResource->jsonSerialize();
if (($partyMeta['fieldsCustomizable'] ?? false) !== true) {
    rc_fail('parties must expose fieldsCustomizable');
}
if (($salesMeta['fieldsCustomizable'] ?? false) !== false) {
    rc_fail('sales-docs must not expose fieldsCustomizable');
}

$allowlist = CustomFieldSchemaTarget::MASTER_CUSTOM_FIELD_TABLES;
foreach (Innoclapps::registeredResources() as $resource) {
    if (! $resource instanceof SorReadResource) {
        continue;
    }
    $table = (new $resource::$model)->getTable();
    $exposes = CustomFieldSchemaTarget::exposesFieldsMenu($resource);
    $expected = $resource::$fieldsCustomizable && in_array($table, $allowlist, true);
    if ($exposes !== $expected) {
        rc_fail($resource::name()." fieldsCustomizable contract: exposes=$exposes expected=$expected");
    }
    if ($exposes) {
        CustomFieldSchemaTarget::assertAllowed(new $resource::$model);
    }
}

$salesDoc = new $salesResource::$model;
try {
    CustomFieldSchemaTarget::assertAllowed($salesDoc);
    rc_fail('acc_sales_docs must not allow custom-field ALTER');
} catch (RuntimeException $e) {
    if ($e->getMessage() !== 'custom_field_sor_table_not_allowlisted') {
        rc_fail('sales doc schema guard: '.$e->getMessage());
    }
}

$rcTag = 'rc'.strtolower(bin2hex(random_bytes(3)));
$unmapped = User::query()->create([
    'name' => $rcTag.' unmapped',
    'email' => $rcTag.'@example.test',
    'password' => bcrypt('RcTest!234'),
    'timezone' => 'Asia/Tehran',
    'date_format' => 'Y-m-d',
    'time_format' => 'H:i',
    'locale' => 'fa_IR',
    'super_admin' => true,
    'access_api' => true,
]);
$app['auth']->guard('web')->setUser($unmapped);
Session::flush();
$unscoped = Innoclapps::resourceByName('parties');
$unscopedCaps = $unscoped->capabilities();
$unscopedMeta = $unscoped->jsonSerialize();
if (($unscopedMeta['authorizedToCreate'] ?? true) !== false || ($unscopedCaps['create'] ?? true) !== false) {
    User::query()->whereKey($unmapped->id)->delete();
    rc_fail('unmapped actor must not receive create capability');
}

$app['auth']->guard('web')->setUser($admin);
Session::put(ShellCompanyScope::SESSION_WORKSPACE, (int) $binding['workspace_id']);
Session::put(ShellCompanyScope::SESSION_COMPANY, (int) $binding['company_id']);
request()->attributes->remove('shell.scope.memo');

$scopedParty = Innoclapps::resourceByName('parties');
$caps = $scopedParty->capabilities();
$meta = $scopedParty->jsonSerialize();
if (($meta['authorizedToCreate'] ?? false) !== ($caps['create'] ?? false)) {
    rc_fail('authorizedToCreate must match capabilities.create');
}
if (! ($caps['create'] ?? false)) {
    rc_fail('mapped super admin expected create on parties');
}

$cfRequest = CustomFieldRequest::createFrom(
    Request::create('/api/custom-fields', 'POST', [
        'resource_name' => 'parties',
        'label' => 'چندگزینه تست',
        'field_type' => 'MultiSelect',
        'field_id' => config('fields.custom_fields.prefix').'multi_opt_test',
        'options' => [['name' => 'الف']],
    ])
)->setContainer($app);
$validator = Validator::make($cfRequest->all(), $cfRequest->rules());
if (! $validator->fails()) {
    rc_fail('MultiSelect custom field must be rejected for parties');
}
$multiMsg = (string) ($validator->errors()->first('field_type') ?: '');
if ($multiMsg === '' || ! str_contains($multiMsg, 'چندگزینه‌ای')) {
    rc_fail('expected Persian multi-option rejection, got: '.$multiMsg);
}

User::query()->whereKey($unmapped->id)->delete();

echo "PASS sor resource contract\n";