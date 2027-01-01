<?php

namespace Modules\Purchasing\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\Purchasing\Models\PurchaseLine as PurchaseLineModel;

class PurchaseLine extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = PurchaseLineModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'purchasing.view';

    protected static string $parentFilterColumn = 'purchase_doc_id';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/purchase-lines')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('purchase_doc_id', __('purchasing::purchasing.fields.purchase_doc_id')),
            Numeric::make('line_no', __('purchasing::purchasing.fields.line_no')),
            Numeric::make('item_id', __('purchasing::purchasing.fields.item_id')),
            Text::make('description', __('purchasing::purchasing.fields.description'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/purchase-lines/{id}')),
            Numeric::make('quantity', __('purchasing::purchasing.fields.quantity')),
            Numeric::make('line_total', __('purchasing::purchasing.fields.line_total')),
            CreatedAt::make()->hidden(),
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
        return __('purchasing::purchasing.purchaseline.plural');
    }

    public static function singularLabel(): string
    {
        return __('purchasing::purchasing.purchaseline.singular');
    }
}
