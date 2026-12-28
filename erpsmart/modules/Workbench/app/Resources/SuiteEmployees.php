<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class SuiteEmployees extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\SuiteEmployees::class;

    public static string $title = 'full_name';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'hr.view';

    protected static string $route = 'suite-employees';

    protected static string $langKey = 'suite_employees';
}
