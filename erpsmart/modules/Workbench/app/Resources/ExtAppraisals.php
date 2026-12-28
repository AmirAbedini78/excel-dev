<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtAppraisals extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtAppraisals::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.people.view';

    protected static string $route = 'ext-appraisals';

    protected static string $langKey = 'ext_appraisals';

    protected static array $extraColumns = ['status'];
}
