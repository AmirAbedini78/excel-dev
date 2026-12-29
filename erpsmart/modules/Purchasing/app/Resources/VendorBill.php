<?php

namespace Modules\Purchasing\Resources;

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
use Modules\Purchasing\Models\VendorBill as VendorBillModel;

class VendorBill extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = VendorBillModel::class;

    public static string $title = 'supplier_invoice_no';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'DocumentText';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'purchasing.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/vendor-bills')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('supplier_invoice_no', __('purchasing::purchasing.fields.supplier_invoice_no'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/vendor-bills/{id}')),
            Date::make('invoice_date', __('purchasing::purchasing.fields.invoice_date')),
            Numeric::make('purchase_order_id', __('purchasing::purchasing.fields.purchase_order_id')),
            Numeric::make('canonical_doc_id', 'فاکتور خرید پیش‌نویس'),
            Numeric::make('total_amount', __('purchasing::purchasing.fields.total_amount')),
            Text::make('status', __('purchasing::purchasing.fields.status')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('supplier_invoice_no', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('purchasing::purchasing.vendorbill.plural');
    }

    public static function singularLabel(): string
    {
        return __('purchasing::purchasing.vendorbill.singular');
    }
}
