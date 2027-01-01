<?php

namespace Modules\Purchasing\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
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
use Modules\Purchasing\Models\ApPayment as ApPaymentModel;

class ApPayment extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = ApPaymentModel::class;

    public static string $title = 'payment_no';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'CurrencyDollar';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'purchasing.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/ap-payments')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('payment_no', __('purchasing::purchasing.fields.payment_no'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/ap-payments/{id}')),
            Date::make('payment_date', __('purchasing::purchasing.fields.payment_date')),
            Numeric::make('amount', __('purchasing::purchasing.fields.amount')),
            Text::make('status', __('purchasing::purchasing.fields.status')),
            Text::make('payment_method', __('purchasing::purchasing.fields.payment_method')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('payment_no', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('purchasing::purchasing.appayment.plural');
    }

    public static function singularLabel(): string
    {
        return __('purchasing::purchasing.appayment.singular');
    }
}
