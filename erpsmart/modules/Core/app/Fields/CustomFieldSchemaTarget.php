<?php

namespace Modules\Core\Fields;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * Resolves which database connection a custom-field ALTER must use.
 * excel-dev SoR models live on connection exceldev. CRM tables stay on the default connection.
 */
final class CustomFieldSchemaTarget
{
    /**
     * Physical master tables where ShellFormDomain persists cf_ columns (master family only).
     *
     * @var list<string>
     */
    public const MASTER_CUSTOM_FIELD_TABLES = [
        'acc_parties',
        'acc_items',
        'acc_item_groups',
        'acc_units',
        'acc_cost_centers',
        'acc_projects',
        'acc_warehouses',
        'acc_accounts',
        'acc_fiscal_years',
    ];

    /** @var list<string> */
    private const CRM_TABLES = [
        'contacts',
        'companies',
        'products',
        'warehouses',
        'deals',
        'users',
    ];

    public static function connectionName(Model $model): string
    {
        $name = $model->getConnectionName();

        return $name !== null && $name !== ''
            ? $name
            : (string) config('database.default');
    }

    public static function usesDefaultConnection(Model $model): bool
    {
        return self::connectionName($model) === (string) config('database.default');
    }

    public static function assertAllowed(Model $model): void
    {
        $table = $model->getTable();
        $connection = self::connectionName($model);

        if ($connection === 'exceldev') {
            if (in_array($table, self::CRM_TABLES, true)) {
                throw new RuntimeException('custom_field_crm_table_forbidden');
            }

            if (! self::masterTableAllowsCustomFields($table)) {
                throw new RuntimeException('custom_field_sor_table_not_allowlisted');
            }

            return;
        }

        if (preg_match('/^(acc_|erp_)/', $table)) {
            throw new RuntimeException('custom_field_sor_requires_exceldev_connection');
        }
    }

    public static function masterTableAllowsCustomFields(string $table): bool
    {
        return in_array($table, self::MASTER_CUSTOM_FIELD_TABLES, true);
    }

    public static function exposesFieldsMenu(\Modules\Core\Resource\Resource $resource): bool
    {
        if (! $resource::$fieldsCustomizable) {
            return false;
        }

        $table = (new $resource::$model)->getTable();
        if (preg_match('/^(acc_|erp_|ai_)/', $table)) {
            return self::masterTableAllowsCustomFields($table);
        }

        return true;
    }
}
