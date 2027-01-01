<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtEsgMetrics extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtEsgMetrics::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.governance.view';

    protected static string $route = 'ext-esg-metrics';

    protected static string $langKey = 'ext_esg_metrics';

    protected static array $extraColumns = ['status'];
}
