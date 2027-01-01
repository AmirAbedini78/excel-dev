<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtSubscriptions extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtSubscriptions::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.commerce.view';

    protected static string $route = 'ext-subscriptions';

    protected static string $langKey = 'ext_subscriptions';

    protected static array $extraColumns = ['status'];
}
