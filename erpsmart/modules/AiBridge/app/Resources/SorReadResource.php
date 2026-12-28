<?php

namespace Modules\AiBridge\Resources;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\AiBridge\Support\ShellCompanyScope;
use Modules\AiBridge\Support\SorModel;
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

        $this->constrainSorQuery($query);

        return SorReadTable::make($query, $request, $identifier)
            ->orderBy(static::$orderBy === 'id' ? 'id' : static::$orderBy, static::$orderByDir);
    }

    public function displayQuery(): Builder
    {
        $query = parent::displayQuery();
        $this->constrainSorQuery($query);

        return $query;
    }

    /**
     * Line tables without company_id inherit company scope from the parent document.
     */
    protected function constrainSorQuery(Builder $query): void
    {
        $model = $query->getModel();
        if ($model instanceof SorModel && $model::companyScopeMode() === 'parent') {
            ShellCompanyScope::constrainViaParent(
                $query,
                $model::companyParentTable(),
                $model::companyParentKey()
            );

            return;
        }

        ShellCompanyScope::constrain($query);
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
