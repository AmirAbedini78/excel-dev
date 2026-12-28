<?php

namespace Modules\Sales\Providers;

use Closure;
use Modules\Core\Support\ModuleServiceProvider;

class SalesServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [
        \Modules\Sales\Resources\SalesDoc::class,
        \Modules\Sales\Resources\SalesDelivery::class,
        \Modules\Sales\Resources\ArReceipt::class,
        \Modules\Sales\Resources\SalesLine::class,
        \Modules\Sales\Resources\SalesDeliveryLine::class,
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
            'sales' => [],
        ];
    }

    protected function moduleName(): string
    {
        return 'Sales';
    }

    protected function moduleNameLower(): string
    {
        return 'sales';
    }
}
