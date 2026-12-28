<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class SuiteCartLines extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\SuiteCartLines::class;

    public static string $title = 'item_id';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'pos.view';

    protected static string $route = 'suite-cart-lines';

    protected static string $langKey = 'suite_cart_lines';

    protected static string $parentFilterColumn = 'cart_id';
}
