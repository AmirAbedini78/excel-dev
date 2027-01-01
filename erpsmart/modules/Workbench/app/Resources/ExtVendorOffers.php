<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtVendorOffers extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtVendorOffers::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.commerce.view';

    protected static string $route = 'ext-vendor-offers';

    protected static string $langKey = 'ext_vendor_offers';

    protected static array $extraColumns = ['status'];
}
