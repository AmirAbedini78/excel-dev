<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class SuiteLeave extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\SuiteLeave::class;

    public static string $title = 'leave_type';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'hr.view';

    protected static string $route = 'suite-leave';

    protected static string $langKey = 'suite_leave';

    protected static array $extraColumns = ['status'];
}
