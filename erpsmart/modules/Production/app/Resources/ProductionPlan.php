<?php

namespace Modules\Production\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\Date;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\Production\Models\ProductionPlan as ProductionPlanModel;

class ProductionPlan extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = ProductionPlanModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'production.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/production-plans')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('bom_id', __('production::production.fields.bom_id')),
            Numeric::make('warehouse_id', __('production::production.fields.warehouse_id')),
            Numeric::make('planned_qty', __('production::production.fields.planned_qty')),
            Date::make('target_date', __('production::production.fields.target_date')),
            Text::make('status', __('production::production.fields.status')),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('status', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('production::production.productionplan.plural');
    }

    public static function singularLabel(): string
    {
        return __('production::production.productionplan.singular');
    }
}
