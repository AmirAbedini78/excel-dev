<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class WorkCompany extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\WorkCompany::class;

    public static string $title = 'name';

    public static ?string $icon = 'OfficeBuilding';

    protected static string $permission = 'companies.view';

    protected static string $route = 'work-companies';

    protected static string $langKey = 'work_companies';
}
