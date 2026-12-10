<?php

namespace Modules\AiBridge\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Scaffold provider for excel-dev AI bridge.
 * Runtime still lives in excel-dev root (ai_api.php / copilot_api.php / AiHostApiEngine)
 * until full Laravel re-home of the control plane.
 */
class AiBridgeServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'AiBridge';

    protected string $moduleNameLower = 'aibridge';

    public function boot(): void
    {
        $this->loadRoutesFrom(module_path($this->moduleName, 'routes/web.php'));
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }
}
