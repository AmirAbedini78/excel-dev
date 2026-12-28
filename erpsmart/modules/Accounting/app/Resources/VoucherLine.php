<?php

namespace Modules\Accounting\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\Accounting\Models\VoucherLine as VoucherLineModel;

class VoucherLine extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = VoucherLineModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.reports.view';

    protected static string $parentFilterColumn = 'voucher_id';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/voucher-lines')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('voucher_id', __('accounting::accounting.fields.voucher_id')),
            Numeric::make('line_no', __('accounting::accounting.fields.line_no')),
            Numeric::make('account_id', __('accounting::accounting.fields.account_id')),
            Text::make('description', __('accounting::accounting.fields.description'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/voucher-lines/{id}')),
            Numeric::make('debit', __('accounting::accounting.fields.debit')),
            Numeric::make('credit', __('accounting::accounting.fields.credit')),
            CreatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('description', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('accounting::accounting.voucherline.plural');
    }

    public static function singularLabel(): string
    {
        return __('accounting::accounting.voucherline.singular');
    }
}
