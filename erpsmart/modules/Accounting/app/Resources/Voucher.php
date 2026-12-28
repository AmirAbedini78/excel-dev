<?php

namespace Modules\Accounting\Resources;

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
use Modules\Accounting\Models\Voucher as VoucherModel;

class Voucher extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = VoucherModel::class;

    public static string $title = 'voucher_no';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'DocumentText';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/vouchers')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('voucher_no', __('accounting::accounting.fields.voucher_no'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/vouchers/{id}')),
            Date::make('voucher_date', __('accounting::accounting.fields.voucher_date')),
            Text::make('voucher_type', __('accounting::accounting.fields.voucher_type')),
            Text::make('status', __('accounting::accounting.fields.status')),
            Numeric::make('total_debit', __('accounting::accounting.fields.total_debit')),
            Numeric::make('total_credit', __('accounting::accounting.fields.total_credit')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('voucher_no', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('accounting::accounting.voucher.plural');
    }

    public static function singularLabel(): string
    {
        return __('accounting::accounting.voucher.singular');
    }
}
