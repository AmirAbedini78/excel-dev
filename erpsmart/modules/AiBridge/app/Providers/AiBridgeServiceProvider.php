<?php

namespace Modules\AiBridge\Providers;

use Closure;
use Modules\Core\Facades\SettingsMenu;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Settings\SettingsMenuItem;
use Modules\Core\Support\ModuleServiceProvider;

/**
 * ErpSmart shell module for excel-dev AI bridge (read-only vertical slice).
 * Mutations / proposal execution remain on excel-dev SoR.
 */
class AiBridgeServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [];

    public function boot(): void
    {
        //
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }

    protected function setup(): void
    {
        //
    }

    public function menu(): array
    {
        return [
            MenuItem::make('عملیات', '#')
                ->id('root-operations')
                ->icon('OfficeBuilding')
                ->position(12)
                ->children([
                    MenuItem::make('نمای شرکت', '/operations/snapshot')->id('operations-snapshot')->icon('OfficeBuilding'),
                    MenuItem::make('طرف‌حساب و کالا', '/operations/master')->id('operations-master')->icon('Users'),
                    MenuItem::make('تراز آزمایشی', '/operations/trial')->id('operations-trial')->icon('ChartSquareBar'),
                    MenuItem::make('صندوق پیشنهاد', '/operations/proposals')->id('operations-proposals')->icon('Inbox'),
                    MenuItem::make('توانایی‌ها', '/operations/capabilities')->id('operations-capabilities')->icon('Sparkles'),
                ]),
        ];
    }

    protected function registerSettingsMenuItems(): void
    {
        SettingsMenu::register(function () {
            return [
                SettingsMenuItem::make('aibridge', __('aibridge::aibridge.settings_title'))
                    ->path('/settings/ai')
                    ->icon('Sparkles')
                    ->order(55),
            ];
        });
    }

    protected function scriptData(): Closure|array
    {
        return [
            'aibridge' => [
                'contract' => 'aibridge-read-v1',
                'mcp_default' => config('aibridge.mcp_default', 'off'),
                'sor_configured' => trim((string) config('aibridge.sor_base_url', '')) !== '',
                'builder_definition_slug' => config('aibridge.builder_definition_slug'),
            ],
        ];
    }

    protected function moduleName(): string
    {
        return 'AiBridge';
    }

    protected function moduleNameLower(): string
    {
        return 'aibridge';
    }
}
