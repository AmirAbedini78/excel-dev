<?php

namespace Modules\Accounting\Resources;

use Modules\Accounting\Models\FixedAsset as FixedAssetModel;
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

class FixedAsset extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = FixedAssetModel::class;

    public static string $title = 'title';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/fixed-assets')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('asset_no', __('accounting::accounting.fields.asset_no')),
            Text::make('title', __('accounting::accounting.fields.title'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/fixed-assets/{id}')),
            Text::make('asset_group', __('accounting::accounting.fields.asset_group')),
            Numeric::make('acquisition_cost', __('accounting::accounting.fields.acquisition_cost')),
            Text::make('status', __('accounting::accounting.fields.status')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('title', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('accounting::accounting.fixedasset.plural');
    }

    public static function singularLabel(): string
    {
        return __('accounting::accounting.fixedasset.singular');
    }
}
