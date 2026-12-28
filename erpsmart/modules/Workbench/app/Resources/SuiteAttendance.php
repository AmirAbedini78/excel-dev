<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class SuiteAttendance extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\SuiteAttendance::class;

    public static string $title = 'work_date';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'hr.view';

    protected static string $route = 'suite-attendance';

    protected static string $langKey = 'suite_attendance';
}
