<?php

namespace Modules\Sales\Resources;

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
use Modules\Sales\Models\SalesDeliveryLine as SalesDeliveryLineModel;

class SalesDeliveryLine extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = SalesDeliveryLineModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'sales.view';

    protected static string $parentFilterColumn = 'delivery_id';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/sales-delivery-lines')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('delivery_id', __('sales::sales.fields.delivery_id')),
            Numeric::make('item_id', __('sales::sales.fields.item_id')),
            Numeric::make('quantity', __('sales::sales.fields.quantity')),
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
        return __('sales::sales.salesdeliveryline.plural');
    }

    public static function singularLabel(): string
    {
        return __('sales::sales.salesdeliveryline.singular');
    }
}
