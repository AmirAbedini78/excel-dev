<?php

namespace Modules\Production\Resources;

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
use Modules\Production\Models\ProductionBomLine as ProductionBomLineModel;

class ProductionBomLine extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = ProductionBomLineModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'production.view';

    protected static string $parentFilterColumn = 'bom_id';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/production-bom-lines')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('bom_id', __('production::production.fields.bom_id')),
            Numeric::make('line_no', __('production::production.fields.line_no')),
            Numeric::make('component_item_id', __('production::production.fields.component_item_id')),
            Numeric::make('quantity_per', __('production::production.fields.quantity_per')),
            Numeric::make('scrap_percent', __('production::production.fields.scrap_percent')),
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
        return __('production::production.productionbomline.plural');
    }

    public static function singularLabel(): string
    {
        return __('production::production.productionbomline.singular');
    }
}
