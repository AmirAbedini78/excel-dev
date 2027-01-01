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
use Modules\Purchasing\Models\PurchaseDoc as PurchaseDocModel;

class PurchaseDoc extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = PurchaseDocModel::class;

    public static string $title = 'document_no';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'DocumentText';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'purchasing.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/purchase-docs')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('document_no', __('purchasing::purchasing.fields.document_no'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/purchase-docs/{id}')),
            Text::make('doc_type', __('purchasing::purchasing.fields.doc_type')),
            Date::make('document_date', __('purchasing::purchasing.fields.document_date')),
            Numeric::make('total_before_discount', 'جمع قبل از تخفیف')->hideFromIndex(),
            Numeric::make('discount_total', 'تخفیف')->hideFromIndex(),
            Numeric::make('tax_total', 'مالیات')->hideFromIndex(),
            Numeric::make('net_total', __('purchasing::purchasing.fields.net_total')),
            Text::make('workflow_status', __('purchasing::purchasing.fields.workflow_status')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('document_no', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('purchasing::purchasing.purchasedoc.plural');
    }

    public static function singularLabel(): string
    {
        return __('purchasing::purchasing.purchasedoc.singular');
    }
}
