<?php

namespace Modules\Inventory\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\Inventory\Models\InventoryLine as InventoryLineModel;

class InventoryLine extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = InventoryLineModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'inventory.view';

    protected static string $parentFilterColumn = 'inventory_doc_id';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/inventory-lines')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('inventory_doc_id', __('inventory::inventory.fields.inventory_doc_id')),
            Numeric::make('line_no', __('inventory::inventory.fields.line_no')),
            Numeric::make('item_id', __('inventory::inventory.fields.item_id')),
            Numeric::make('quantity', __('inventory::inventory.fields.quantity')),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('id', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('inventory::inventory.inventoryline.plural');
    }

    public static function singularLabel(): string
    {
        return __('inventory::inventory.inventoryline.singular');
    }
}
