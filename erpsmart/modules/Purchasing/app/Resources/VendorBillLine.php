<?php

namespace Modules\Purchasing\Resources;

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
use Modules\Purchasing\Models\VendorBillLine as VendorBillLineModel;

class VendorBillLine extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = VendorBillLineModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'purchasing.view';

    protected static string $parentFilterColumn = 'bill_id';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/vendor-bill-lines')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('bill_id', __('purchasing::purchasing.fields.bill_id')),
            Numeric::make('item_id', __('purchasing::purchasing.fields.item_id')),
            Numeric::make('quantity', __('purchasing::purchasing.fields.quantity')),
            Numeric::make('line_total', __('purchasing::purchasing.fields.line_total')),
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
        return __('purchasing::purchasing.vendorbillline.plural');
    }

    public static function singularLabel(): string
    {
        return __('purchasing::purchasing.vendorbillline.singular');
    }
}
