<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtTransfers extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtTransfers::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.warehouse.view';

    protected static string $route = 'ext-transfers';

    protected static string $langKey = 'ext_transfers';

    protected static array $extraColumns = ['status'];
}
