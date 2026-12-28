<?php

namespace Modules\Workflow\Providers;

use Closure;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Support\ModuleServiceProvider;

class WorkflowServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [
        \Modules\Workflow\Resources\WorkflowDefinition::class,
        \Modules\Workflow\Resources\WorkflowStep::class,
        \Modules\Workflow\Resources\WorkflowCase::class,
        \Modules\Workflow\Resources\WorkflowEvent::class,
    ];

    public function boot(): void
    {
        //
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }

    public function menu(): array
    {
        return [
            MenuItem::make('استودیو فرآیند', '/workflow-studio')->icon('ChartSquareBar')->position(19),
        ];
    }

    protected function scriptData(): Closure|array
    {
        return [
            'workflow' => [],
        ];
    }

    protected function moduleName(): string
    {
        return 'Workflow';
    }

    protected function moduleNameLower(): string
    {
        return 'workflow';
    }
}
