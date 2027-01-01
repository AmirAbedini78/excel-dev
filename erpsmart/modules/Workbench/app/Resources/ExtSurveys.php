<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtSurveys extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtSurveys::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.growth.view';

    protected static string $route = 'ext-surveys';

    protected static string $langKey = 'ext_surveys';

    protected static array $extraColumns = ['status'];
}
