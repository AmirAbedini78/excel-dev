<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtCountLines extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtCountLines::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.warehouse.view';

    protected static string $route = 'ext-count-lines';

    protected static string $langKey = 'ext_count_lines';

    protected static array $extraColumns = ['status'];
}
