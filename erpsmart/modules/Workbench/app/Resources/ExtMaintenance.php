<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtMaintenance extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtMaintenance::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.factory.view';

    protected static string $route = 'ext-maintenance';

    protected static string $langKey = 'ext_maintenance';

    protected static array $extraColumns = ['status'];
}
