<?php

namespace Modules\Workflow\Resources;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Contracts\Resources\AcceptsCustomFields;
use Modules\Core\Contracts\Resources\Tableable;
use Modules\Core\Contracts\Resources\WithResourceRoutes;
use Modules\Core\Fields\ID;
use Modules\Core\Fields\Numeric;
use Modules\Core\Fields\Text;
use Modules\Core\Filters\Text as TextFilter;
use Modules\Core\Http\Requests\ResourceRequest;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Table\Column;
use Modules\Workflow\Models\WorkflowStep as WorkflowStepModel;

class WorkflowStep extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = WorkflowStepModel::class;

    public static string $title = 'title';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'workflow.view';

    protected static string $parentFilterColumn = 'definition_id';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/workflow-steps')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('definition_id', __('workflow::workflow.fields.definition_id')),
            Numeric::make('step_no', __('workflow::workflow.fields.step_no')),
            Text::make('title', __('workflow::workflow.fields.title'))
                ->primary()
                ->tapIndexColumn(fn (Column $column) => $column->width('280px')->minWidth('180px')->primary()->route('/workflow-steps/{id}')),
            Numeric::make('due_hours', __('workflow::workflow.fields.due_hours')),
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
        return __('workflow::workflow.workflowstep.plural');
    }

    public static function singularLabel(): string
    {
        return __('workflow::workflow.workflowstep.singular');
    }
}
