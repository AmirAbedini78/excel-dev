<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtEngineeringChanges extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtEngineeringChanges::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.factory.view';

    protected static string $route = 'ext-engineering-changes';

    protected static string $langKey = 'ext_engineering_changes';

    protected static array $extraColumns = ['status'];
}
