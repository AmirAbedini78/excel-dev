<?php

namespace Modules\Inventory\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\Date;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\Inventory\Models\StockMovement as StockMovementModel;

class StockMovement extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = StockMovementModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'inventory.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/stock-movements')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Date::make('movement_date', __('inventory::inventory.fields.movement_date')),
            Text::make('movement_type', __('inventory::inventory.fields.movement_type'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/stock-movements/{id}')),
            Text::make('direction', __('inventory::inventory.fields.direction')),
            Numeric::make('item_id', __('inventory::inventory.fields.item_id')),
            Numeric::make('warehouse_id', __('inventory::inventory.fields.warehouse_id')),
            Numeric::make('quantity', __('inventory::inventory.fields.quantity')),
            Text::make('status', __('inventory::inventory.fields.status')),
            CreatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('reference_no', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('inventory::inventory.stockmovement.plural');
    }

    public static function singularLabel(): string
    {
        return __('inventory::inventory.stockmovement.singular');
    }
}
