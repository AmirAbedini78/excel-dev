<?php

namespace Modules\Treasury\Resources;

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
use Modules\Treasury\Models\CashAccount as CashAccountModel;

class CashAccount extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = CashAccountModel::class;

    public static string $title = 'name';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'CurrencyDollar';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/cash-accounts')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('code', __('treasury::treasury.fields.code')),
            Text::make('name', __('treasury::treasury.fields.name'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/cash-accounts/{id}')),
            Text::make('account_kind', __('treasury::treasury.fields.account_kind')),
            Text::make('bank_name', __('treasury::treasury.fields.bank_name')),
            Text::make('account_no', __('treasury::treasury.fields.account_no')),
            Text::make('iban', __('treasury::treasury.fields.iban')),
            Numeric::make('opening_balance', __('treasury::treasury.fields.opening_balance')),
            Boolean::make('active', __('treasury::treasury.fields.active')),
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
        return __('treasury::treasury.cashaccount.plural');
    }

    public static function singularLabel(): string
    {
        return __('treasury::treasury.cashaccount.singular');
    }
}
