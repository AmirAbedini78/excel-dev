<?php

namespace Modules\Treasury\Providers;

use Closure;
use Modules\Core\Support\ModuleServiceProvider;

class TreasuryServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [
        \Modules\Treasury\Resources\CashAccount::class,
        \Modules\Treasury\Resources\AccCheck::class,
        \Modules\Treasury\Resources\CashTransaction::class,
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
            'treasury' => [],
        ];
    }

    protected function moduleName(): string
    {
        return 'Treasury';
    }

    protected function moduleNameLower(): string
    {
        return 'treasury';
    }
}
