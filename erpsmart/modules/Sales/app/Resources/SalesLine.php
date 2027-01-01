<?php

namespace Modules\Sales\Resources;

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
use Modules\Sales\Models\SalesLine as SalesLineModel;

class SalesLine extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = SalesLineModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'sales.view';

    protected static string $parentFilterColumn = 'sales_doc_id';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/sales-lines')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('sales_doc_id', __('sales::sales.fields.sales_doc_id')),
            Numeric::make('line_no', __('sales::sales.fields.line_no')),
            Numeric::make('item_id', __('sales::sales.fields.item_id')),
            Text::make('description', __('sales::sales.fields.description'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/sales-lines/{id}')),
            Numeric::make('quantity', __('sales::sales.fields.quantity')),
            Numeric::make('line_total', __('sales::sales.fields.line_total')),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('description', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('sales::sales.salesline.plural');
    }

    public static function singularLabel(): string
    {
        return __('sales::sales.salesline.singular');
    }
}
