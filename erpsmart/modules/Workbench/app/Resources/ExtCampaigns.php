<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtCampaigns extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtCampaigns::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.growth.view';

    protected static string $route = 'ext-campaigns';

    protected static string $langKey = 'ext_campaigns';

    protected static array $extraColumns = ['status'];
}
