<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class SuiteTimesheets extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\SuiteTimesheets::class;

    public static string $title = 'work_date';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'projects.view';

    protected static string $route = 'suite-timesheets';

    protected static string $langKey = 'suite_timesheets';
}
