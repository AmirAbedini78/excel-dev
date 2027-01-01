<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtCycleCounts extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtCycleCounts::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.warehouse.view';

    protected static string $route = 'ext-cycle-counts';

    protected static string $langKey = 'ext_cycle_counts';

    protected static array $extraColumns = ['status'];
}
