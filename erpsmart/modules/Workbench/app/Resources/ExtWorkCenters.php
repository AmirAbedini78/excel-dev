<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtWorkCenters extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtWorkCenters::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.factory.view';

    protected static string $route = 'ext-work-centers';

    protected static string $langKey = 'ext_work_centers';

    protected static array $extraColumns = ['status'];
}
