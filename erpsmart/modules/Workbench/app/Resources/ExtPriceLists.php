<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtPriceLists extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtPriceLists::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.commerce.view';

    protected static string $route = 'ext-price-lists';

    protected static string $langKey = 'ext_price_lists';

    protected static array $extraColumns = ['status'];
}
