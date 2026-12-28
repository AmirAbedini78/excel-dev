<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtRepairOrders extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtRepairOrders::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.service.view';

    protected static string $route = 'ext-repair-orders';

    protected static string $langKey = 'ext_repair_orders';

    protected static array $extraColumns = ['status'];
}
