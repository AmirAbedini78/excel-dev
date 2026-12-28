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
use Modules\Sales\Models\SalesDelivery as SalesDeliveryModel;

class SalesDelivery extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = SalesDeliveryModel::class;

    public static string $title = 'delivery_no';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Truck';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'sales.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/sales-deliveries')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('delivery_no', __('sales::sales.fields.delivery_no'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/sales-deliveries/{id}')),
            Date::make('delivery_date', __('sales::sales.fields.delivery_date')),
            Numeric::make('sales_doc_id', __('sales::sales.fields.sales_doc_id')),
            Text::make('status', __('sales::sales.fields.status')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('delivery_no', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('sales::sales.salesdelivery.plural');
    }

    public static function singularLabel(): string
    {
        return __('sales::sales.salesdelivery.singular');
    }
}
