<?php

namespace Modules\Accounting\Providers;

use Closure;
use Modules\Core\Support\ModuleServiceProvider;

class AccountingServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [
        \Modules\Accounting\Resources\TrialBalanceLine::class,
        \Modules\Accounting\Resources\ChartAccount::class,
        \Modules\Accounting\Resources\Voucher::class,
        \Modules\Accounting\Resources\VoucherLine::class,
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
            'accounting' => [],
        ];
    }

    protected function moduleName(): string
    {
        return 'Accounting';
    }

    protected function moduleNameLower(): string
    {
        return 'accounting';
    }
}
