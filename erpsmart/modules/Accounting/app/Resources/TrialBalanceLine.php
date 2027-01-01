<?php

namespace Modules\Accounting\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\Boolean;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\Date;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Fields\UpdatedAt;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\Accounting\Models\TrialBalanceLine as TrialBalanceLineModel;

class TrialBalanceLine extends SorReadResource implements Tableable, WithResourceRoutes
{
    public static string $model = TrialBalanceLineModel::class;

    public static string $title = 'name';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'ChartSquareBar';

    public static bool $fieldsCustomizable = false;

    protected static string $permission = 'accounting.reports.view';

    protected static bool $reportOnly = true;

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/trial-balance-lines')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('code', __('accounting::accounting.fields.code')),
            Text::make('name', __('accounting::accounting.fields.name'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/trial-balance-lines/{id}')),
            Text::make('account_type', __('accounting::accounting.fields.account_type')),
            $this->computedNumeric('debit', __('accounting::accounting.fields.debit')),
            $this->computedNumeric('credit', __('accounting::accounting.fields.credit')),
            $this->computedNumeric('balance', __('accounting::accounting.fields.balance')),
            $this->computedDate('as_of_date', __('accounting::accounting.fields.as_of_date')),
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
        return __('accounting::accounting.trialbalanceline.plural');
    }

    public static function singularLabel(): string
    {
        return __('accounting::accounting.trialbalanceline.singular');
    }
}
