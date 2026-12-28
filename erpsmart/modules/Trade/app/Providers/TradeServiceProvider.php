<?php

namespace Modules\Trade\Providers;

use Closure;
use Modules\Core\Menu\MenuItem;
use Modules\Core\Support\ModuleServiceProvider;

class TradeServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [
        \Modules\Trade\Resources\TradeCase::class,
        \Modules\Trade\Resources\TradeShipment::class,
        \Modules\Trade\Resources\TradeCost::class,
        \Modules\Trade\Resources\TradeMilestone::class,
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
            MenuItem::make('بازرگانی و لجستیک', '/trading')->icon('ChartSquareBar')->position(19),
        ];
    }

    protected function scriptData(): Closure|array
    {
        return [
            'trade' => [],
        ];
    }

    protected function moduleName(): string
    {
        return 'Trade';
    }

    protected function moduleNameLower(): string
    {
        return 'trade';
    }
}
