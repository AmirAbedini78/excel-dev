<?php

namespace Modules\Accounting\Resources;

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
use Modules\Accounting\Models\ChartAccount as ChartAccountModel;

class ChartAccount extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = ChartAccountModel::class;

    public static string $title = 'name';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'BookOpen';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.view';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/chart-accounts')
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
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/chart-accounts/{id}')),
            Text::make('account_type', __('accounting::accounting.fields.account_type')),
            Text::make('nature', __('accounting::accounting.fields.nature')),
            Boolean::make('allow_posting', __('accounting::accounting.fields.allow_posting')),
            Boolean::make('active', __('accounting::accounting.fields.active')),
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
        return __('accounting::accounting.chartaccount.plural');
    }

    public static function singularLabel(): string
    {
        return __('accounting::accounting.chartaccount.singular');
    }
}
