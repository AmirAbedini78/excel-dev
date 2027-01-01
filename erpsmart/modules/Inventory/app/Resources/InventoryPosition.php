<?php

namespace Modules\Inventory\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\Boolean;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\Date;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Fields\UpdatedAt;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\Inventory\Models\InventoryPosition as InventoryPositionModel;

class InventoryPosition extends SorReadResource implements Tableable, WithResourceRoutes
{
    public static string $model = InventoryPositionModel::class;

    public static string $title = 'name';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = false;

    protected static string $permission = 'inventory.view';

    protected static bool $reportOnly = true;

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/inventory-positions')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('code', __('inventory::inventory.fields.code')),
            Text::make('name', __('inventory::inventory.fields.name'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/inventory-positions/{id}')),
            $this->computedNumeric('on_hand', __('inventory::inventory.fields.on_hand')),
            $this->computedNumeric('reserved', __('inventory::inventory.fields.reserved')),
            $this->computedNumeric('available', __('inventory::inventory.fields.available')),
            Numeric::make('min_stock', __('inventory::inventory.fields.min_stock')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('name', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('inventory::inventory.inventoryposition.plural');
    }

    public static function singularLabel(): string
    {
        return __('inventory::inventory.inventoryposition.singular');
    }
}
