<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtServiceContracts extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtServiceContracts::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.service.view';

    protected static string $route = 'ext-service-contracts';

    protected static string $langKey = 'ext_service_contracts';

    protected static array $extraColumns = ['status'];
}
