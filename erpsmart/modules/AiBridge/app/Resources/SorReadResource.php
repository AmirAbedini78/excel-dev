<?php

namespace Modules\AiBridge\Resources;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\AiBridge\Support\ShellCompanyScope;
use Modules\Core\Facades\Innoclapps;
use Modules\Core\Fields\Numeric;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Resource\Resource;
use Modules\Core\Table\Column;
use Modules\Core\Table\Table;

abstract class SorReadResource extends Resource
{
    protected static string $permission = 'ai.use';

    public function table(Builder $query, ResourceRequest $request, string $identifier): Table
    {
        if (! $this->authorized($request)) {
            $query->whereRaw('1 = 0');
        }

        ShellCompanyScope::constrain($query);

        return SorReadTable::make($query, $request, $identifier)
            ->orderBy(static::$orderBy === 'id' ? 'id' : static::$orderBy, static::$orderByDir);
    }

    public function displayQuery(): Builder
    {
        $query = parent::displayQuery();
        ShellCompanyScope::constrain($query);

        return $query;
    }

    public function jsonResource(): string
    {
        return \Modules\Core\Resource\JsonResource::class;
    }

    public function registerPermissions(): void
    {
        $permission = static::$permission;
        $resource = $this;

        Innoclapps::permissions(function ($manager) use ($resource, $permission) {
            $manager->group(['name' => $resource->name(), 'as' => $resource->label()], function ($manager) use ($permission, $resource) {
                $manager->view('view', [
                    'as' => $resource->label(),
                    'permissions' => [
                        $permission => $resource->label(),
                    ],
                ]);
            });
        });
    }

    protected function authorized(ResourceRequest $request): bool
    {
        $user = $request->user();

        return (bool) ($user?->isSuperAdmin() || $user?->can(static::$permission));
    }

    /**
     * Domain-computed values are not physical SoR columns.
     * ResourceTable still SELECTs index attributes, so the query uses a stub
     * and the model accessor fills the displayed amount.
     */
    protected function computedNumeric(string $attribute, string $label): Numeric
    {
        if (! preg_match('/^[a-z_]+$/', $attribute)) {
            throw new \InvalidArgumentException('computed_attribute_invalid');
        }

        return Numeric::make($attribute, $label)
            ->searchable(false)
            ->tapIndexColumn(function (Column $column) use ($attribute) {
                $column->queryAs(DB::raw('0 as `'.$attribute.'`'))
                    ->sortable(false)
                    ->appends($attribute);
            });
    }
}
