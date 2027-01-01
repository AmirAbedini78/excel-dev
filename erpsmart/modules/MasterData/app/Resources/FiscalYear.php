<?php

namespace Modules\MasterData\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\Boolean;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\Date;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Text;
use Modules\Core\Fields\UpdatedAt;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\MasterData\Models\FiscalYear as FiscalYearModel;

class FiscalYear extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = FiscalYearModel::class;

    public static string $title = 'title';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.master.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/fiscal-years')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('title', __('masterdata::masterdata.fields.title'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/fiscal-years/{id}')),
            Date::make('start_date', __('masterdata::masterdata.fields.start_date')),
            Date::make('end_date', __('masterdata::masterdata.fields.end_date')),
            Text::make('status', __('masterdata::masterdata.fields.status')),
            Boolean::make('is_active', __('masterdata::masterdata.fields.is_active')),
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
        return __('masterdata::masterdata.fiscalyear.plural');
    }

    public static function singularLabel(): string
    {
        return __('masterdata::masterdata.fiscalyear.singular');
    }
}
