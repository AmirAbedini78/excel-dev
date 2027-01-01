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
use Modules\Production\Models\ProductionBom as ProductionBomModel;

class ProductionBom extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = ProductionBomModel::class;

    public static string $title = 'code';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'production.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/production-boms')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('code', __('production::production.fields.code'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/production-boms/{id}')),
            Numeric::make('revision', __('production::production.fields.revision')),
            Numeric::make('output_item_id', __('production::production.fields.output_item_id')),
            Numeric::make('output_qty', __('production::production.fields.output_qty')),
            Text::make('status', __('production::production.fields.status')),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('code', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('production::production.productionbom.plural');
    }

    public static function singularLabel(): string
    {
        return __('production::production.productionbom.singular');
    }
}
