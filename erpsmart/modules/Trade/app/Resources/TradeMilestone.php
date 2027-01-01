<?php

namespace Modules\Trade\Resources;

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
use Modules\Trade\Models\TradeMilestone as TradeMilestoneModel;

class TradeMilestone extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = TradeMilestoneModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'trade.view';

    protected static string $parentFilterColumn = 'trade_case_id';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/trade-milestones')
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
            Text::make('milestone_type', __('trade::trade.fields.milestone_type')),
            Date::make('planned_date', __('trade::trade.fields.planned_date')),
            Date::make('actual_date', __('trade::trade.fields.actual_date')),
            Text::make('status', __('trade::trade.fields.status')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('milestone_type', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('trade::trade.trademilestone.plural');
    }

    public static function singularLabel(): string
    {
        return __('trade::trade.trademilestone.singular');
    }
}
