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
use Modules\Workflow\Models\WorkflowEvent as WorkflowEventModel;

class WorkflowEvent extends SorReadResource implements AcceptsCustomFields, Tableable, WithResourceRoutes
{
    public static string $model = WorkflowEventModel::class;

    public static string $title = 'id';

    public static bool $hasDetailView = true;

    public static ?string $icon = 'Collection';

    public static bool $fieldsCustomizable = true;

    protected static string $permission = 'workflow.view';

    protected static string $parentFilterColumn = 'case_id';

    public function menu(): array
    {
        return [
            MenuItem::make(static::label(), '/workflow-events')
                ->icon(static::$icon)
                ->position(20)
                ->singularName(static::singularLabel()),
        ];
    }

    public function fields(ResourceRequest $request): array
    {
        return [
            ID::make()->hidden(),
            Numeric::make('case_id', __('workflow::workflow.fields.case_id')),
            Numeric::make('step_no', __('workflow::workflow.fields.step_no')),
            Text::make('action', __('workflow::workflow.fields.action')),
            Text::make('previous_status', __('workflow::workflow.fields.previous_status')),
            Text::make('next_status', __('workflow::workflow.fields.next_status')),
        ];
    }

    public function filters(ResourceRequest $request): array
    {
        return [
            TextFilter::make('action', static::singularLabel())->withoutNullOperators(),
        ];
    }

    public static function label(): string
    {
        return __('workflow::workflow.workflowevent.plural');
    }

    public static function singularLabel(): string
    {
        return __('workflow::workflow.workflowevent.singular');
    }
}
