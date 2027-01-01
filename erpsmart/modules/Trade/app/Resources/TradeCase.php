<?php

namespace Modules\Trade\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Fields\UpdatedAt;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\Trade\Models\TradeCase as TradeCaseModel;

class TradeCase extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = TradeCaseModel::class;

    public static string $title = 'case_no';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'trade.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/trade-cases')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('case_no', __('trade::trade.fields.case_no'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/trade-cases/{id}')),
            Numeric::make('purchase_doc_id', __('trade::trade.fields.purchase_doc_id')),
            Text::make('incoterm', __('trade::trade.fields.incoterm')),
            Text::make('currency_code', __('trade::trade.fields.currency_code')),
            Text::make('status', __('trade::trade.fields.status')),
            Text::make('clearance_status', __('trade::trade.fields.clearance_status')),
            Text::make('customs_declaration_no', __('trade::trade.fields.customs_declaration_no')),
            Text::make('customs_office', __('trade::trade.fields.customs_office')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('case_no', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('trade::trade.tradecase.plural');
    }

    public static function singularLabel(): string
    {
        return __('trade::trade.tradecase.singular');
    }
}
