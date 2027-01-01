<?php

namespace Modules\Sales\Resources;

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
use Modules\Sales\Models\ArReceipt as ArReceiptModel;

class ArReceipt extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = ArReceiptModel::class;

    public static string $title = 'receipt_no';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'CurrencyDollar';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'sales.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/ar-receipts')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('receipt_no', __('sales::sales.fields.receipt_no'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/ar-receipts/{id}')),
            Date::make('receipt_date', __('sales::sales.fields.receipt_date')),
            Numeric::make('amount', __('sales::sales.fields.amount')),
            Text::make('status', __('sales::sales.fields.status')),
            Text::make('payment_method', __('sales::sales.fields.payment_method')),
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
        return __('sales::sales.arreceipt.plural');
    }

    public static function singularLabel(): string
    {
        return __('sales::sales.arreceipt.singular');
    }
}
