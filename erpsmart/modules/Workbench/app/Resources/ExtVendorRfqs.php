<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtVendorRfqs extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtVendorRfqs::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.commerce.view';

    protected static string $route = 'ext-vendor-rfqs';

    protected static string $langKey = 'ext_vendor_rfqs';

    protected static array $extraColumns = ['status'];
}
