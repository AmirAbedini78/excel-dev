<?php

namespace Modules\PartyCrm\Providers;

use Closure;
use Modules\Core\Support\ModuleServiceProvider;

class PartyCrmServiceProvider extends ModuleServiceProvider
{
    protected array $resources = [
        \Modules\PartyCrm\Resources\CrmOpportunity::class,
        \Modules\PartyCrm\Resources\CrmPartyContact::class,
        \Modules\PartyCrm\Resources\CrmActivity::class,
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
            'partycrm' => [],
        ];
    }

    protected function moduleName(): string
    {
        return 'PartyCrm';
    }

    protected function moduleNameLower(): string
    {
        return 'partycrm';
    }
}
