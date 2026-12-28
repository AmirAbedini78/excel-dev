<?php
/**
 * Connection-aware custom-field schema for excel-dev SoR tables.
 * Adds then removes a probe column on acc_parties. Never ALTERs CRM contacts/warehouses.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/erpsmart/vendor/autoload.php';
$app = require $root.'/erpsmart/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function cf_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

use Illuminate\Support\Facades\Schema;
use Modules\Core\Fields\CustomFieldSchemaTarget;
use Modules\Core\Fields\CustomFieldService;
use Modules\Core\Models\CustomField;
use Modules\MasterData\Models\Party;

$party = new Party;

if (CustomFieldSchemaTarget::connectionName($party) !== 'exceldev') {
    cf_fail('party model is not on exceldev');
}

CustomFieldSchemaTarget::assertAllowed($party);

$crmWarehouse = new class extends Illuminate\Database\Eloquent\Model
{
    protected $connection = 'mysql';

    protected $table = 'warehouses';
};
CustomFieldSchemaTarget::assertAllowed($crmWarehouse);

$crmWarehouse = new class extends Illuminate\Database\Eloquent\Model
{
    protected $connection = 'exceldev';

    protected $table = 'warehouses';
};
try {
    CustomFieldSchemaTarget::assertAllowed($crmWarehouse);
    cf_fail('exceldev must not ALTER CRM warehouses');
} catch (RuntimeException $e) {
    if ($e->getMessage() !== 'custom_field_crm_table_forbidden') {
        cf_fail('warehouse guard: '.$e->getMessage());
    }
}

$crmParties = new class extends Illuminate\Database\Eloquent\Model
{
    protected $connection = 'mysql';

    protected $table = 'acc_parties';
};
try {
    CustomFieldSchemaTarget::assertAllowed($crmParties);
    cf_fail('SoR acc_parties must not ALTER on the CRM connection');
} catch (RuntimeException $e) {
    if ($e->getMessage() !== 'custom_field_sor_requires_exceldev_connection') {
        cf_fail('crm connection guard: '.$e->getMessage());
    }
}

$fieldId = 'cf_sor_probe';
$excel = Schema::connection('exceldev');
$crmHasProbeBefore = Schema::hasTable('contacts') && Schema::hasColumn('contacts', $fieldId);
$crmWarehouseHasProbeBefore = Schema::hasTable('warehouses') && Schema::hasColumn('warehouses', $fieldId);

$existing = CustomField::query()->where('resource_name', 'parties')->where('field_id', $fieldId)->first();
$service = new CustomFieldService;
if ($existing) {
    $service->delete($existing);
}

$created = $service->create([
    'resource_name' => 'parties',
    'label' => 'کاوش ستون SoR',
    'field_type' => 'Text',
    'field_id' => $fieldId,
]);

if (! $excel->hasColumn('acc_parties', $fieldId)) {
    cf_fail('custom field column was not added on exceldev.acc_parties');
}
if (Schema::hasTable('contacts') && Schema::hasColumn('contacts', $fieldId) && ! $crmHasProbeBefore) {
    $service->delete($created);
    cf_fail('custom field ALTER leaked onto CRM contacts');
}
if (Schema::hasTable('warehouses') && Schema::hasColumn('warehouses', $fieldId) && ! $crmWarehouseHasProbeBefore) {
    $service->delete($created);
    cf_fail('custom field ALTER leaked onto CRM warehouses');
}

$service->delete($created);

if ($excel->hasColumn('acc_parties', $fieldId)) {
    cf_fail('probe column was not dropped from acc_parties');
}

echo "PASS sor custom field schema\n";
