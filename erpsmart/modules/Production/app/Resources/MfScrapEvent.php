<?php

namespace Modules\Production\Resources;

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
use Modules\Production\Models\MfScrapEvent as MfScrapEventModel;

class MfScrapEvent extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = MfScrapEventModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'production.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/mf-scrap-events')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('production_order_id', __('production::production.fields.production_order_id')),
            Numeric::make('quantity', __('production::production.fields.quantity')),
            Text::make('reason', __('production::production.fields.reason')),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('reason', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('production::production.mfscrapevent.plural');
    }

    public static function singularLabel(): string
    {
        return __('production::production.mfscrapevent.singular');
    }
}
