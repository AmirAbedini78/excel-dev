<?php

namespace Modules\Assistant\Providers;

use Closure;
use Modules\Core\Facades\SettingsMenu;
use Modules\Core\Settings\SettingsMenuItem;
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
        return [];
    }

    protected function registerSettingsMenuItems(): void
    {
        SettingsMenu::register(function () {
            return [
                SettingsMenuItem::make('aibridge', __('assistant::assistant.settings_title'))
                    ->path('/ai')
                    ->icon('Sparkles')
                    ->order(55),
            ];
        });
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
