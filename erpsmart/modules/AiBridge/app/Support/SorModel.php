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

    protected static function booted(): void
    {
        static::addGlobalScope('shellCompany', function (Builder $builder) {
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
