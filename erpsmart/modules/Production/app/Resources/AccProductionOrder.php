<?php

namespace Modules\Production\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Fields\UpdatedAt;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\Production\Models\AccProductionOrder as AccProductionOrderModel;

class AccProductionOrder extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = AccProductionOrderModel::class;

    public static string $title = 'order_no';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'production.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/acc-production-orders')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('order_no', __('production::production.fields.order_no'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/acc-production-orders/{id}')),
            Numeric::make('product_item_id', __('production::production.fields.product_item_id')),
            Numeric::make('planned_qty', __('production::production.fields.planned_qty')),
            Numeric::make('actual_qty', __('production::production.fields.actual_qty')),
            Text::make('status', __('production::production.fields.status')),
            Numeric::make('actual_total_cost', __('production::production.fields.actual_total_cost')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('order_no', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('production::production.accproductionorder.plural');
    }

    public static function singularLabel(): string
    {
        return __('production::production.accproductionorder.singular');
    }
}
