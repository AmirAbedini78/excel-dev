<?php

namespace Modules\Production\Providers;

use Closure;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Support\ModuleServiceProvider;

class ProductionServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [
        \Modules\Production\Resources\AccBom::class,
        \Modules\Production\Resources\AccBomLine::class,
        \Modules\Production\Resources\AccProductionOrder::class,
        \Modules\Production\Resources\ProductionBom::class,
        \Modules\Production\Resources\ProductionBomLine::class,
        \Modules\Production\Resources\ProductionPlan::class,
        \Modules\Production\Resources\MfProductionOrder::class,
        \Modules\Production\Resources\MfOrderBomSnapshot::class,
        \Modules\Production\Resources\MfMaterialIssue::class,
        \Modules\Production\Resources\MfMaterialIssueLine::class,
        \Modules\Production\Resources\MfFgReceipt::class,
        \Modules\Production\Resources\MfQcEvent::class,
        \Modules\Production\Resources\MfScrapEvent::class,
        \Modules\Production\Resources\MfWorkOp::class,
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
            MenuItem::make('تولید و ساخت', '/manufacturing')->icon('ChartSquareBar')->position(19),
        ];
    }

    protected function scriptData(): Closure|array
    {
        return [
            'production' => [],
        ];
    }

    protected function moduleName(): string
    {
        return 'Production';
    }

    protected function moduleNameLower(): string
    {
        return 'production';
    }
}
