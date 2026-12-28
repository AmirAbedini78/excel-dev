<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class SuiteCarts extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\SuiteCarts::class;

    public static string $title = 'register_id';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'pos.view';

    protected static string $route = 'suite-carts';

    protected static string $langKey = 'suite_carts';

    protected static array $extraColumns = ['status'];
}
