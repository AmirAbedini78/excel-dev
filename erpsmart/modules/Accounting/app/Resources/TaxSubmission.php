<?php

namespace Modules\Accounting\Resources;

use Modules\Accounting\Models\TaxSubmission as TaxSubmissionModel;
use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\CreatedAt;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Text;
use Modules\Core\Fields\UpdatedAt;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;

class TaxSubmission extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = TaxSubmissionModel::class;

    public static string $title = 'submission_type';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'accounting.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/tax-submissions')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('submission_type', __('accounting::accounting.fields.submission_type'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/tax-submissions/{id}')),
            Text::make('period_key', __('accounting::accounting.fields.period_key')),
            Text::make('status', __('accounting::accounting.fields.status')),
            Text::make('external_reference', __('accounting::accounting.fields.external_reference')),
            CreatedAt::make()->hidden(),
            UpdatedAt::make()->hidden(),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('submission_type', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('accounting::accounting.taxsubmission.plural');
    }

    public static function singularLabel(): string
    {
        return __('accounting::accounting.taxsubmission.singular');
    }
}
