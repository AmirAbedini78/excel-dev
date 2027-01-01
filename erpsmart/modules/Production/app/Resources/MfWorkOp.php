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
use Modules\Production\Models\MfWorkOp as MfWorkOpModel;

class MfWorkOp extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = MfWorkOpModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'production.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/mf-work-ops')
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
            Text::make('op_type', __('production::production.fields.op_type')),
            Numeric::make('minutes', __('production::production.fields.minutes')),
            Numeric::make('output_qty', __('production::production.fields.output_qty')),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('op_type', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('production::production.mfworkop.plural');
    }

    public static function singularLabel(): string
    {
        return __('production::production.mfworkop.singular');
    }
}
