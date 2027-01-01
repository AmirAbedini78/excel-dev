<?php

namespace Modules\MasterData\Providers;

use Closure;
use Modules\Core\Support\ModuleServiceProvider;

class MasterDataServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [
        \Modules\MasterData\Resources\Party::class,
        \Modules\MasterData\Resources\Item::class,
        \Modules\MasterData\Resources\ItemGroup::class,
        \Modules\MasterData\Resources\AccUnit::class,
        \Modules\MasterData\Resources\CostCenter::class,
        \Modules\MasterData\Resources\AccProject::class,
        \Modules\MasterData\Resources\FiscalYear::class,
        \Modules\MasterData\Resources\CompanyProfile::class,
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
            'masterdata' => [],
        ];
    }

    protected function moduleName(): string
    {
        return 'MasterData';
    }

    protected function moduleNameLower(): string
    {
        return 'masterdata';
    }
}
