<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class DailyPlan extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\DailyPlan::class;

    public static string $title = 'work_description';

    public static ?string $icon = 'Calendar';

    protected static string $permission = 'daily.view';

    protected static string $route = 'daily-plans';

    protected static string $langKey = 'daily_plans';

    protected static array $extraColumns = ['day_name', 'status'];
}
