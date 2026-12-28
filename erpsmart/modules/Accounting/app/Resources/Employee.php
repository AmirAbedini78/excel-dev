<?php

namespace Modules\Accounting\Resources;

use Modules\Accounting\Models\Employee as EmployeeModel;
use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\Boolean;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Text;
use Modules\Core\Fields\UpdatedAt;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;

class Employee extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = EmployeeModel::class;

    public static string $title = 'last_name';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/employees')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('personnel_no', __('accounting::accounting.fields.personnel_no')),
            Text::make('first_name', __('accounting::accounting.fields.first_name')),
            Text::make('last_name', __('accounting::accounting.fields.last_name'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/employees/{id}')),
            Text::make('employment_type', __('accounting::accounting.fields.employment_type')),
            Boolean::make('active', __('accounting::accounting.fields.active')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('last_name', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('accounting::accounting.employee.plural');
    }

    public static function singularLabel(): string
    {
        return __('accounting::accounting.employee.singular');
    }
}
