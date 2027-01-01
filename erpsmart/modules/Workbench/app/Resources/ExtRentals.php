<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtRentals extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtRentals::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.commerce.view';

    protected static string $route = 'ext-rentals';

    protected static string $langKey = 'ext_rentals';

    protected static array $extraColumns = ['status'];
}
