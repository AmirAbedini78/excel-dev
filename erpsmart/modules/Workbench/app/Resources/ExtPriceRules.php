<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtPriceRules extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtPriceRules::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.commerce.view';

    protected static string $route = 'ext-price-rules';

    protected static string $langKey = 'ext_price_rules';

    protected static array $extraColumns = ['status'];
}
