<?php

namespace Modules\AiBridge\Support;

use Illuminate\Database\Eloquent\Builder;
use Modules\Core\Models\Model;
use Modules\Core\Contracts\Resources\Resourceable as ResourceableContract;
use Modules\Core\Resource\Resourceable;

/**
 * Eloquent adapter over excel-dev SoR tables.
 * Lives outside Models/ so SaaS ModelService does not instantiate this base.
 * Company scope comes from ShellActorMap. No dual-write into CRM tables.
 */
abstract class SorModel extends Model implements ResourceableContract
{
    use Resourceable;

    protected $connection = 'exceldev';

    protected $guarded = [];

    /**
     * self: table has company_id.
     * parent: line table scoped through parent document.
     * nullable: company_id may be null; still require mapped company, show workspace-level rows too.
     */
    protected static string $companyScope = 'self';

    protected static string $companyParentTable = '';

    protected static string $companyParentKey = '';

    /** excel-dev workspace permission the mapped actor must hold. */
    protected static string $rootPermission = '';

    /** Column holding the excel-dev user id for user-owned rows. */
    protected static string $ownerColumn = '';

    public static function companyScopeMode(): string
    {
        return static::$companyScope;
    }

    public static function companyParentTable(): string
    {
        return static::$companyParentTable;
    }

    public static function companyParentKey(): string
    {
        return static::$companyParentKey;
    }

    /** Optional fixed visibility filter such as is_archived=0. */
    protected static array $visibleWhere = [];

    public static function applyCompanyScope(Builder $builder): void
    {
        match (static::$companyScope) {
            'parent' => ShellCompanyScope::constrainViaParent($builder, static::$companyParentTable, static::$companyParentKey),
            'nullable' => ShellCompanyScope::constrainNullableCompany($builder),
            'company' => ShellCompanyScope::constrainCompanyRow($builder),
            'workspace' => ShellCompanyScope::constrainWorkspace($builder),
            'client_company' => ShellCompanyScope::constrainClientCompany($builder),
            default => ShellCompanyScope::constrain($builder),
        };
        foreach (static::$visibleWhere as $column => $value) {
            $builder->where($builder->getModel()->getTable().'.'.$column, $value);
        }
    }

    protected static function booted(): void
    {
        static::addGlobalScope('shellCompany', function (Builder $builder) {
            $permission = static::$rootPermission !== ''
                ? static::$rootPermission
                : ShellPermission::forModel(static::class);
            ShellCompanyScope::constrainRootAccess($builder, $permission, static::$ownerColumn);

            static::applyCompanyScope($builder);
        });

        $denyWrite = static function (): void {
            abort(403, 'SoR records are read-only in this shell slice.');
        };

        static::creating($denyWrite);
        static::updating($denyWrite);
        static::deleting($denyWrite);
    }
}
