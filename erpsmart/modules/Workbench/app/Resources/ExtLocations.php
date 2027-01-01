<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtLocations extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtLocations::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.warehouse.view';

    protected static string $route = 'ext-locations';

    protected static string $langKey = 'ext_locations';

    protected static array $extraColumns = ['status'];
}
