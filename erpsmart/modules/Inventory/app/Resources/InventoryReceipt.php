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
use Modules\Core\Fields\UpdatedAt;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\Inventory\Models\InventoryReceipt as InventoryReceiptModel;

class InventoryReceipt extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = InventoryReceiptModel::class;

    public static string $title = 'receipt_no';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Inbox';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'inventory.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/inventory-receipts')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('receipt_no', __('inventory::inventory.fields.receipt_no'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/inventory-receipts/{id}')),
            Date::make('receipt_date', __('inventory::inventory.fields.receipt_date')),
            Numeric::make('warehouse_id', __('inventory::inventory.fields.warehouse_id')),
            Text::make('source_type', __('inventory::inventory.fields.source_type')),
            Text::make('status', __('inventory::inventory.fields.status')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('receipt_no', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('inventory::inventory.inventoryreceipt.plural');
    }

    public static function singularLabel(): string
    {
        return __('inventory::inventory.inventoryreceipt.singular');
    }
}
