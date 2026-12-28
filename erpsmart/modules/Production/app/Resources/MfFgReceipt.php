<?php

namespace Modules\Production\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\Production\Models\MfFgReceipt as MfFgReceiptModel;

class MfFgReceipt extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = MfFgReceiptModel::class;

    public static string $title = 'receipt_no';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'production.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/mf-fg-receipts')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('receipt_no', __('production::production.fields.receipt_no'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/mf-fg-receipts/{id}')),
            Numeric::make('production_order_id', __('production::production.fields.production_order_id')),
            Numeric::make('warehouse_id', __('production::production.fields.warehouse_id')),
            Numeric::make('quantity', __('production::production.fields.quantity')),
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
        return __('production::production.mffgreceipt.plural');
    }

    public static function singularLabel(): string
    {
        return __('production::production.mffgreceipt.singular');
    }
}
