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
     * self: table has company_id. parent: line table scoped through parent document.
     */
    protected static string $companyScope = 'self';

    protected static string $companyParentTable = '';

    protected static string $companyParentKey = '';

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

    protected static function booted(): void
    {
        static::addGlobalScope('shellCompany', function (Builder $builder) {
            if (static::$companyScope === 'parent') {
                ShellCompanyScope::constrainViaParent(
                    $builder,
                    static::$companyParentTable,
                    static::$companyParentKey
                );

                return;
            }

            ShellCompanyScope::constrain($builder);
        });

        $denyWrite = static function (): void {
            abort(403, 'SoR records are read-only in this shell slice.');
        };

        static::creating($denyWrite);
        static::updating($denyWrite);
        static::deleting($denyWrite);
    }
}
