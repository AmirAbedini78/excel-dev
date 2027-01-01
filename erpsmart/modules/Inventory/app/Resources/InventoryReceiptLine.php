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
use Modules\Inventory\Models\InventoryReceiptLine as InventoryReceiptLineModel;

class InventoryReceiptLine extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = InventoryReceiptLineModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'inventory.view';

    protected static string $parentFilterColumn = 'receipt_id';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/inventory-receipt-lines')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('receipt_id', __('inventory::inventory.fields.receipt_id')),
            Numeric::make('line_no', __('inventory::inventory.fields.line_no')),
            Numeric::make('item_id', __('inventory::inventory.fields.item_id')),
            Numeric::make('received_qty', __('inventory::inventory.fields.received_qty')),
            Numeric::make('accepted_qty', __('inventory::inventory.fields.accepted_qty')),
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
        return __('inventory::inventory.inventoryreceiptline.plural');
    }

    public static function singularLabel(): string
    {
        return __('inventory::inventory.inventoryreceiptline.singular');
    }
}
