<?php

namespace Modules\Assistant\Providers;

use Closure;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Support\ModuleServiceProvider;

class AssistantServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [
        \Modules\Assistant\Resources\AiProposal::class,
        \Modules\Assistant\Resources\AiConversation::class,
        \Modules\Assistant\Resources\AiJob::class,
        \Modules\Assistant\Resources\AiRagSource::class,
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
            MenuItem::make('دستیار هوشمند', '/assistant')
                ->icon('Sparkles')
                ->position(18),
        ];
    }

    protected function scriptData(): Closure|array
    {
        return [
            'assistant' => [],
        ];
    }

    protected function moduleName(): string
    {
        return 'Assistant';
    }

    protected function moduleNameLower(): string
    {
        return 'assistant';
    }
}
