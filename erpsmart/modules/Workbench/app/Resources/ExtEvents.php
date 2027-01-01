<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtEvents extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtEvents::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.growth.view';

    protected static string $route = 'ext-events';

    protected static string $langKey = 'ext_events';

    protected static array $extraColumns = ['status'];
}
