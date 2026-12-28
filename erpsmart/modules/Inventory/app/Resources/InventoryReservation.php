<?php

namespace Modules\Inventory\Resources;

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
use Modules\Inventory\Models\InventoryReservation as InventoryReservationModel;

class InventoryReservation extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = InventoryReservationModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'LockClosed';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'inventory.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/inventory-reservations')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('item_id', __('inventory::inventory.fields.item_id'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/inventory-reservations/{id}')),
            Numeric::make('warehouse_id', __('inventory::inventory.fields.warehouse_id')),
            Numeric::make('quantity', __('inventory::inventory.fields.quantity')),
            Text::make('status', __('inventory::inventory.fields.status')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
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
        return __('inventory::inventory.inventoryreservation.plural');
    }

    public static function singularLabel(): string
    {
        return __('inventory::inventory.inventoryreservation.singular');
    }
}
