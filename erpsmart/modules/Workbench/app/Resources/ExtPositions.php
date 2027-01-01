<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtPositions extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtPositions::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.people.view';

    protected static string $route = 'ext-positions';

    protected static string $langKey = 'ext_positions';

    protected static array $extraColumns = ['status'];
}
