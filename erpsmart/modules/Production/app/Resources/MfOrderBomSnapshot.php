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
use Modules\Production\Models\MfOrderBomSnapshot as MfOrderBomSnapshotModel;

class MfOrderBomSnapshot extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = MfOrderBomSnapshotModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'production.view';

    protected static string $parentFilterColumn = 'production_order_id';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/mf-order-bom-snapshots')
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
            Numeric::make('line_no', __('production::production.fields.line_no')),
            Numeric::make('component_item_id', __('production::production.fields.component_item_id')),
            Numeric::make('required_qty', __('production::production.fields.required_qty')),
            Numeric::make('issued_qty', __('production::production.fields.issued_qty')),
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
        return __('production::production.mforderbomsnapshot.plural');
    }

    public static function singularLabel(): string
    {
        return __('production::production.mforderbomsnapshot.singular');
    }
}
