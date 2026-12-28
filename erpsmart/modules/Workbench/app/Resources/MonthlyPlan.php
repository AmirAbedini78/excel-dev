<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class MonthlyPlan extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\MonthlyPlan::class;

    public static string $title = 'work_type';

    public static ?string $icon = 'Calendar';

    protected static string $permission = 'monthly.view';

    protected static string $route = 'monthly-plans';

    protected static string $langKey = 'monthly_plans';
}
