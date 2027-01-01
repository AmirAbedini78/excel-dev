<?php

namespace Modules\Accounting\Resources;

use Modules\Accounting\Models\PayrollLine as PayrollLineModel;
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

class PayrollLine extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = PayrollLineModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.view';

    protected static string $parentFilterColumn = 'payroll_run_id';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/payroll-lines')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('payroll_run_id', __('accounting::accounting.fields.payroll_run_id')),
            Numeric::make('employee_id', __('accounting::accounting.fields.employee_id')),
            Numeric::make('work_days', __('accounting::accounting.fields.work_days')),
            Numeric::make('net_amount', __('accounting::accounting.fields.net_amount')),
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
        return __('accounting::accounting.payrollline.plural');
    }

    public static function singularLabel(): string
    {
        return __('accounting::accounting.payrollline.singular');
    }
}
