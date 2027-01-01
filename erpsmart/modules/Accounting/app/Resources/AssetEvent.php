<?php

namespace Modules\Accounting\Resources;

use Modules\Accounting\Models\AssetEvent as AssetEventModel;
use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\Date;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;

class AssetEvent extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = AssetEventModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.view';

    protected static string $parentFilterColumn = 'asset_id';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/asset-events')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('asset_id', __('accounting::accounting.fields.asset_id')),
            Text::make('event_type', __('accounting::accounting.fields.event_type')),
            Date::make('event_date', __('accounting::accounting.fields.event_date')),
            Numeric::make('amount', __('accounting::accounting.fields.amount')),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('event_type', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('accounting::accounting.assetevent.plural');
    }

    public static function singularLabel(): string
    {
        return __('accounting::accounting.assetevent.singular');
    }
}
