<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtFleet extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtFleet::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.governance.view';

    protected static string $route = 'ext-fleet';

    protected static string $langKey = 'ext_fleet';

    protected static array $extraColumns = ['status'];
}
