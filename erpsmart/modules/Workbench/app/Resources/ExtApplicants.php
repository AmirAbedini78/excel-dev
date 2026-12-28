<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtApplicants extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtApplicants::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.people.view';

    protected static string $route = 'ext-applicants';

    protected static string $langKey = 'ext_applicants';

    protected static array $extraColumns = ['status'];
}
