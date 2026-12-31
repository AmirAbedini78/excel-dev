<?php

namespace Modules\Treasury\Resources;

use Modules\AiBridge\Fields\SorSelect;
use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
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
use Modules\Treasury\Models\AccCheck as AccCheckModel;

class AccCheck extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = AccCheckModel::class;

    public static string $title = 'check_no';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'CreditCard';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/acc-checks')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('check_no', __('treasury::treasury.fields.check_no'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/acc-checks/{id}')),
            Text::make('direction', __('treasury::treasury.fields.direction')),
            Numeric::make('amount', __('treasury::treasury.fields.amount')),
            Date::make('due_date', __('treasury::treasury.fields.due_date')),
            SorSelect::make('status', __('treasury::treasury.fields.status'))->choices([
                'open' => 'باز',
                'received' => 'وصول',
                'paid' => 'پرداخت',
                'bounced' => 'برگشتی',
                'canceled' => 'باطل',
            ]),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('check_no', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('treasury::treasury.acccheck.plural');
    }

    public static function singularLabel(): string
    {
        return __('treasury::treasury.acccheck.singular');
    }
}
