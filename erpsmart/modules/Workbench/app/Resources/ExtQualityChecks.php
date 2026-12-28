<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtQualityChecks extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtQualityChecks::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.factory.view';

    protected static string $route = 'ext-quality-checks';

    protected static string $langKey = 'ext_quality_checks';

    protected static array $extraColumns = ['status'];
}
