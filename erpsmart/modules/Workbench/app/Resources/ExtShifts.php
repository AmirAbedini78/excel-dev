<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtShifts extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtShifts::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.people.view';

    protected static string $route = 'ext-shifts';

    protected static string $langKey = 'ext_shifts';

    protected static array $extraColumns = ['status'];
}
