<?php

namespace Modules\Inventory\Providers;

use Closure;
use Modules\Core\Support\ModuleServiceProvider;

class InventoryServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [
        \Modules\Inventory\Resources\AccWarehouse::class,
        \Modules\Inventory\Resources\InventoryPosition::class,
        \Modules\Inventory\Resources\InventoryDoc::class,
        \Modules\Inventory\Resources\StockMovement::class,
        \Modules\Inventory\Resources\InventoryReceipt::class,
        \Modules\Inventory\Resources\InventoryReservation::class,
        \Modules\Inventory\Resources\InventoryLine::class,
        \Modules\Inventory\Resources\InventoryReceiptLine::class,
    ];

    public function boot(): void
    {
        //
    }

    public function register(): void
    {
        $this->app->register(RouteServiceProvider::class);
    }

    protected function scriptData(): Closure|array
    {
        return [
            'inventory' => [],
        ];
    }

    protected function moduleName(): string
    {
        return 'Inventory';
    }

    protected function moduleNameLower(): string
    {
        return 'inventory';
    }
}
