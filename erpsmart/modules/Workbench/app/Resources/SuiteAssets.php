<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class SuiteAssets extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\SuiteAssets::class;

    public static string $title = 'name';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'assets.view';

    protected static string $route = 'suite-assets';

    protected static string $langKey = 'suite_assets';
}
