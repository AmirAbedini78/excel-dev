<?php

namespace Modules\Workflow\Resources;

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
use Modules\Workflow\Models\WorkflowCase as WorkflowCaseModel;

class WorkflowCase extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = WorkflowCaseModel::class;

    public static string $title = 'title';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'workflow.view';


    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/workflow-cases')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Text::make('code', __('workflow::workflow.fields.code')),
            Text::make('title', __('workflow::workflow.fields.title'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/workflow-cases/{id}')),
            Text::make('status', __('workflow::workflow.fields.status')),
            Numeric::make('current_step', __('workflow::workflow.fields.current_step')),
            Numeric::make('amount', __('workflow::workflow.fields.amount')),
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
        return __('workflow::workflow.workflowcase.plural');
    }

    public static function singularLabel(): string
    {
        return __('workflow::workflow.workflowcase.singular');
    }
}
