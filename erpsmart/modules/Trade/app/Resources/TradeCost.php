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
use Modules\Trade\Models\TradeCost as TradeCostModel;

class TradeCost extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = TradeCostModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'trade.view';

    protected static string $parentFilterColumn = 'trade_case_id';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/trade-costs')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('trade_case_id', __('trade::trade.fields.trade_case_id')),
            Text::make('cost_type', __('trade::trade.fields.cost_type')),
            Text::make('basis', __('trade::trade.fields.basis')),
            Numeric::make('amount_irr', __('trade::trade.fields.amount_irr')),
            Text::make('status', __('trade::trade.fields.status')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('cost_type', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('trade::trade.tradecost.plural');
    }

    public static function singularLabel(): string
    {
        return __('trade::trade.tradecost.singular');
    }
}
