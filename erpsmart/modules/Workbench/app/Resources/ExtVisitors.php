<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtVisitors extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtVisitors::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.governance.view';

    protected static string $route = 'ext-visitors';

    protected static string $langKey = 'ext_visitors';

    protected static array $extraColumns = ['status'];
}
