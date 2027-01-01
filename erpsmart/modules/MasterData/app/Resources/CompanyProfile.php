<?php

namespace Modules\MasterData\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Text;
use Modules\Core\Fields\UpdatedAt;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\MasterData\Models\CompanyProfile as CompanyProfileModel;

class CompanyProfile extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = CompanyProfileModel::class;

    public static string $title = 'trade_name';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.master.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/company-profiles')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('trade_name', __('masterdata::masterdata.fields.trade_name'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/company-profiles/{id}')),
            Text::make('activity_type', __('masterdata::masterdata.fields.activity_type')),
            Text::make('tax_office_name', __('masterdata::masterdata.fields.tax_office_name')),
            Text::make('taxpayer_connection_status', __('masterdata::masterdata.fields.taxpayer_connection_status')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('trade_name', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('masterdata::masterdata.companyprofile.plural');
    }

    public static function singularLabel(): string
    {
        return __('masterdata::masterdata.companyprofile.singular');
    }
}
