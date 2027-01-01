<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtWorkOrders extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtWorkOrders::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.factory.view';

    protected static string $route = 'ext-work-orders';

    protected static string $langKey = 'ext_work_orders';

    protected static array $extraColumns = ['status'];
}
