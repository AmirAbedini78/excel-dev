<?php
/**
 * Remaining native SoR modules: read-only policies, CRM ownership, hidden tax secrets.
 * Does not seed companies or post GL/stock/cash.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function nd_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

use Modules\Accounting\Models\TaxSubmission;
use Modules\AiBridge\Support\SorModel;
use Modules\Core\Fields\CustomFieldSchemaTarget;
use Modules\MasterData\Models\CompanyProfile;
use Modules\PartyCrm\Models\CrmOpportunity;
use Modules\Production\Models\AccBom;
use Modules\Production\Policies\AccBomPolicy;
use Modules\Purchasing\Policies\PurchaseDocPolicy;
use Modules\Trade\Models\TradeCase;
use Modules\Users\Models\User;
use Modules\Workflow\Models\WorkflowDefinition;

$required = [
    $root.'/erpsmart/modules/Production/module.json',
    $root.'/erpsmart/modules/Trade/module.json',
    $root.'/erpsmart/modules/Workflow/module.json',
    $root.'/erpsmart/modules/PartyCrm/module.json',
    $root.'/erpsmart/modules/Sales/app/Resources/SalesLine.php',
    $root.'/erpsmart/modules/Inventory/app/Resources/InventoryReceiptLine.php',
];
foreach ($required as $path) {
    if (! is_file($path)) {
        nd_fail('missing '.$path);
    }
}

$bom = new AccBom;
if ($bom->getConnectionName() !== 'exceldev' || $bom->getTable() !== 'acc_boms') {
    nd_fail('AccBom is not on exceldev.acc_boms');
}
if (! $bom instanceof SorModel) {
    nd_fail('AccBom must extend SorModel');
}

$trade = new TradeCase;
if ($trade->getTable() !== 'acc_trade_cases') {
    nd_fail('TradeCase table mismatch');
}

$workflow = new WorkflowDefinition;
if ($workflow->getTable() !== 'erp_workflow_definitions') {
    nd_fail('WorkflowDefinition table mismatch');
}

$opp = new CrmOpportunity;
if ($opp->getTable() !== 'crm_opportunities') {
    nd_fail('CrmOpportunity table mismatch');
}
try {
    CustomFieldSchemaTarget::assertAllowed($opp);
    nd_fail('crm_opportunities must not be custom-field alterable under current allowlist');
} catch (RuntimeException $e) {
    if ($e->getMessage() !== 'custom_field_sor_table_not_allowlisted') {
        nd_fail('unexpected crm custom-field error '.$e->getMessage());
    }
}

$profile = new CompanyProfile;
$hidden = $profile->getHidden();
if (! in_array('taxpayer_private_key_enc', $hidden, true)) {
    nd_fail('company profile must hide taxpayer private key');
}

$tax = new TaxSubmission;
if (! in_array('request_json', $tax->getHidden(), true)) {
    nd_fail('tax submission must hide request payload');
}

$user = new User;
$user->forceFill(['id' => 1]);
$policy = new AccBomPolicy;
if ($policy->create($user) !== false || $policy->update($user, $bom) !== false) {
    nd_fail('unauthenticated industrial BOM writes must stay closed');
}
$purchasePolicy = new PurchaseDocPolicy;
if ($purchasePolicy->create($user) !== false) {
    nd_fail('purchasing writes must stay closed');
}

foreach ([
    [\Modules\Workbench\Models\LegacyNote::class, 'notes', 'workspace'],
    [\Modules\Workbench\Models\LegacyPhonebook::class, 'phonebook_entries', 'client_company'],
    [\Modules\Workbench\Models\LegacyLibrary::class, 'library_files', 'workspace'],
] as [$class, $table, $scope]) {
    $model = new $class;
    if ($model->getConnectionName() !== 'exceldev' || $model->getTable() !== $table) {
        nd_fail("$class is not on exceldev.$table");
    }
    if ($class::companyScopeMode() !== $scope) {
        nd_fail("$class scope mismatch");
    }
    if (! str_contains($model->newQuery()->toSql(), '1 = 0')) {
        nd_fail("$class must be empty for an unmapped actor");
    }
    if (! Illuminate\Support\Facades\Schema::connection('exceldev')->hasTable($table)) {
        nd_fail("missing exceldev.$table");
    }
}
$legacyNotePolicy = new \Modules\Workbench\Policies\LegacyNotePolicy;
$legacyPhonePolicy = new \Modules\Workbench\Policies\LegacyPhonebookPolicy;
$legacyLibraryPolicy = new \Modules\Workbench\Policies\LegacyLibraryPolicy;
$note = new \Modules\Workbench\Models\LegacyNote;
$phone = new \Modules\Workbench\Models\LegacyPhonebook;
$library = new \Modules\Workbench\Models\LegacyLibrary;
if ($legacyNotePolicy->create($user) !== false || $legacyNotePolicy->update($user, $note) !== false
    || $legacyPhonePolicy->create($user) !== false || $legacyPhonePolicy->update($user, $phone) !== false
    || $legacyLibraryPolicy->create($user) !== false || $legacyLibraryPolicy->update($user, $library) !== false) {
    nd_fail('legacy suite writes must stay closed');
}

$emptyLocaleUser = new User;
$emptyLocaleUser->forceFill(['locale' => '']);
if ($emptyLocaleUser->preferredLocale() !== (string) config('app.locale')) {
    nd_fail('empty user locale must follow config(app.locale)');
}
$explicitLocaleUser = new User;
$explicitLocaleUser->forceFill(['locale' => 'en']);
if ($explicitLocaleUser->preferredLocale() !== 'en') {
    nd_fail('an explicit user locale must stay unchanged');
}
$userServiceSource = (string) file_get_contents($root.'/erpsmart/modules/Users/app/Services/UserService.php');
if (! str_contains($userServiceSource, "config('app.locale')")) {
    nd_fail('UserService must default an empty locale from config(app.locale)');
}
$invitationForm = (string) file_get_contents($root.'/erpsmart/modules/Users/resources/js/components/UserInvitationAcceptForm.vue');
if (! str_contains($invitationForm, "scriptConfig('locale')") || str_contains($invitationForm, "locale: 'en'")) {
    nd_fail('invitation accept must default locale from the rendered app locale');
}
$vendorBillResource = (string) file_get_contents($root.'/erpsmart/modules/Purchasing/app/Resources/VendorBill.php');
$sorRelations = (string) file_get_contents($root.'/erpsmart/modules/AiBridge/app/Support/SorRelations.php');
$sorRead = (string) file_get_contents($root.'/erpsmart/modules/AiBridge/app/Resources/SorReadResource.php');
if (! str_contains($vendorBillResource, "canonical_doc_id")
    || ! str_contains($sorRelations, "'canonical_doc_id' => 'acc_purchase_docs'")
    || ! str_contains($sorRead, "'canonical_doc_id' => 'فاکتور خرید پیش‌نویس'")) {
    nd_fail('matched vendor bills must link canonical_doc_id to the draft purchase invoice');
}

$gateway = file_get_contents($root.'/erpsmart/modules/AiBridge/app/Services/RootAppGateway.php');
if (! str_contains($gateway, 'function domainSurface')) {
    nd_fail('domainSurface missing');
}
if (! str_contains($gateway, 'Never posts GL, stock, or cash')) {
    nd_fail('domainSurface write guard comment missing');
}

$reader = file_get_contents($root.'/erpsmart/modules/AiBridge/app/Support/DomainSurfaceReader.php');
foreach (['::companyPolicy(', '::wipFgGlPolicy(', '::ensureCompanyPolicy(', '::isGoodsMatchEnforced(', 'INSERT ', 'UPDATE '] as $forbidden) {
    if (str_contains(substr($reader, (int) strpos($reader, 'class DomainSurfaceReader')), $forbidden)) {
        nd_fail('domain surface reader calls a writing path: '.$forbidden);
    }
}

$schema = Illuminate\Support\Facades\Schema::connection('exceldev');
app()->setLocale('fa_IR');
foreach (['Production', 'Trade', 'Workflow', 'PartyCrm', 'Accounting', 'Assistant', 'MasterData', 'Sales', 'Inventory', 'Purchasing'] as $module) {
    foreach (glob($root."/erpsmart/modules/$module/app/Resources/*.php") as $file) {
        $base = basename($file, '.php');
        $resource = "Modules\\$module\\Resources\\$base";
        $model = new $resource::$model;
        if (! $model instanceof SorModel || ! $schema->hasTable($model->getTable())) {
            nd_fail("$resource is not backed by an exceldev table");
        }
        if (! str_contains($model->newQuery()->toSql(), '1 = 0')) {
            nd_fail("$resource must be empty for an unmapped actor");
        }
        $policy = new ("Modules\\$module\\Policies\\{$base}Policy");
        if ($policy->create($user) !== false || $policy->update($user, $model) !== false || $policy->delete($user, $model) !== false) {
            nd_fail("$resource policy allows writes");
        }
        preg_match_all("/__\\('([^']+)'\\)/", (string) file_get_contents($file), $keys);
        foreach ($keys[1] as $key) {
            if (__($key) === $key) {
                nd_fail("missing fa_IR key $key");
            }
        }
        if (CustomFieldSchemaTarget::exposesFieldsMenu(new $resource)) {
            CustomFieldSchemaTarget::assertAllowed($model);
        }
    }
}

$gatewayService = app(Modules\AiBridge\Services\RootAppGateway::class);
$binding = collect($gatewayService->bindings(1))->firstWhere('usable', true);
if ($binding) {
    $actor = ['erpsmart_user_id' => 1, 'workspace_id' => (int) $binding['workspace_id'], 'company_id' => (int) $binding['company_id']];
    foreach (['p2p', 'costing', 'bi', 'workflows', 'production', 'trade'] as $kind) {
        $surface = $gatewayService->domainSurface($kind, $actor);
        if ($surface['mutation'] !== false || $surface['posting'] !== 'blocked' || ! empty($surface['result']['unavailable']) || empty($surface['result']['sections'])) {
            nd_fail("surface $kind did not return a read-only report");
        }
    }
    try {
        $gatewayService->domainSurface('p2p', ['erpsmart_user_id' => 999999] + $actor);
        nd_fail('unmapped actor read a domain surface');
    } catch (RuntimeException) {
    }
    echo "domain surfaces: 6 read-only reports verified\n";
}

echo "NATIVE REMAINING DOMAINS TEST: PASS\n";
