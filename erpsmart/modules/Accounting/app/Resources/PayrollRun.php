<?php

namespace Modules\Accounting\Resources;

use Modules\Accounting\Models\PayrollRun as PayrollRunModel;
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

class PayrollRun extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = PayrollRunModel::class;

    public static string $title = 'title';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/payroll-runs')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('period_key', __('accounting::accounting.fields.period_key')),
            Text::make('title', __('accounting::accounting.fields.title'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/payroll-runs/{id}')),
            Text::make('status', __('accounting::accounting.fields.status')),
            Numeric::make('gross_total', __('accounting::accounting.fields.gross_total')),
            Numeric::make('net_total', __('accounting::accounting.fields.net_total')),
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
        return __('accounting::accounting.payrollrun.plural');
    }

    public static function singularLabel(): string
    {
        return __('accounting::accounting.payrollrun.singular');
    }
}
