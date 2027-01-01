<?php

namespace Modules\Production\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\Boolean;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Fields\UpdatedAt;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\Production\Models\AccBom as AccBomModel;

class AccBom extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = AccBomModel::class;

    public static string $title = 'name';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'production.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/acc-boms')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('code', __('production::production.fields.code')),
            Text::make('name', __('production::production.fields.name'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/acc-boms/{id}')),
            Text::make('version_no', __('production::production.fields.version_no')),
            Numeric::make('product_item_id', __('production::production.fields.product_item_id')),
            Numeric::make('output_qty', __('production::production.fields.output_qty')),
            Boolean::make('active', __('production::production.fields.active')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('name', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('production::production.accbom.plural');
    }

    public static function singularLabel(): string
    {
        return __('production::production.accbom.singular');
    }
}
