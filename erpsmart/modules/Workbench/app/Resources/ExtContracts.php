<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtContracts extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtContracts::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.people.view';

    protected static string $route = 'ext-contracts';

    protected static string $langKey = 'ext_contracts';

    protected static array $extraColumns = ['status'];
}
