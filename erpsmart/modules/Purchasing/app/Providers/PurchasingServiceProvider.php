<?php

namespace Modules\Purchasing\Providers;

use Closure;
use Modules\Core\Support\ModuleServiceProvider;


class PurchasingServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [
        \Modules\Purchasing\Resources\PurchaseDoc::class,
        \Modules\Purchasing\Resources\PurchaseLine::class,
        \Modules\Purchasing\Resources\VendorBill::class,
        \Modules\Purchasing\Resources\VendorBillLine::class,
        \Modules\Purchasing\Resources\ApPayment::class,
    ];

    public function menu(): array
    {
        return [];
    }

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
            'purchasing' => [],
        ];
    }

    protected function moduleName(): string
    {
        return 'Purchasing';
    }

    protected function moduleNameLower(): string
    {
        return 'purchasing';
    }
}
