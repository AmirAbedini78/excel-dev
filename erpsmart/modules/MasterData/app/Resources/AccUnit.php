<?php

namespace Modules\MasterData\Resources;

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
use Modules\MasterData\Models\AccUnit as AccUnitModel;

class AccUnit extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = AccUnitModel::class;

    public static string $title = 'name';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Scale';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.master.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/acc-units')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('code', __('masterdata::masterdata.fields.code')),
            Text::make('name', __('masterdata::masterdata.fields.name'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/acc-units/{id}')),
            Numeric::make('decimal_places', __('masterdata::masterdata.fields.decimal_places')),
            Boolean::make('active', __('masterdata::masterdata.fields.active')),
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
        return __('masterdata::masterdata.accunit.plural');
    }

    public static function singularLabel(): string
    {
        return __('masterdata::masterdata.accunit.singular');
    }
}
