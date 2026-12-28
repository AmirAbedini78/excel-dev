<?php

namespace Modules\Accounting\Providers;

use Closure;
use Modules\Core\Support\ModuleServiceProvider;

use Modules\Core\Menu\MenuItem;

class AccountingServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [
        \Modules\Accounting\Resources\TrialBalanceLine::class,
        \Modules\Accounting\Resources\ChartAccount::class,
        \Modules\Accounting\Resources\Voucher::class,
        \Modules\Accounting\Resources\VoucherLine::class,
        \Modules\Accounting\Resources\Employee::class,
        \Modules\Accounting\Resources\PayrollRun::class,
        \Modules\Accounting\Resources\PayrollLine::class,
        \Modules\Accounting\Resources\FixedAsset::class,
        \Modules\Accounting\Resources\AssetEvent::class,
        \Modules\Accounting\Resources\PeriodClose::class,
        \Modules\Accounting\Resources\TaxSubmission::class,
    ];

    public function menu(): array
    {
        return [
            MenuItem::make('گزارش بهای تمام‌شده', '/costing-reports')->icon('ChartSquareBar')->position(19),
            MenuItem::make('گزارش هوش تجاری', '/bi-reports')->icon('ChartSquareBar')->position(19),
        ];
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
