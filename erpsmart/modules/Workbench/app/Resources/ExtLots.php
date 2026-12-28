<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtLots extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtLots::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.warehouse.view';

    protected static string $route = 'ext-lots';

    protected static string $langKey = 'ext_lots';

    protected static array $extraColumns = ['status'];
}
