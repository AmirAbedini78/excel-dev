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

            if (! preg_match('/^(acc_|erp_|ai_)/', $table)) {
                throw new RuntimeException('custom_field_sor_table_not_allowlisted');
            }

            return;
        }

        if (preg_match('/^(acc_|erp_)/', $table)) {
            throw new RuntimeException('custom_field_sor_requires_exceldev_connection');
        }
    }
}
