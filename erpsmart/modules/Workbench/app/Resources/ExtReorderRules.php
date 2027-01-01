<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtReorderRules extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtReorderRules::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.warehouse.view';

    protected static string $route = 'ext-reorder-rules';

    protected static string $langKey = 'ext_reorder_rules';

    protected static array $extraColumns = ['status'];
}
