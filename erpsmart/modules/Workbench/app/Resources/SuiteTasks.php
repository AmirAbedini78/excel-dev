<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class SuiteTasks extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\SuiteTasks::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'projects.view';

    protected static string $route = 'suite-tasks';

    protected static string $langKey = 'suite_tasks';
}
