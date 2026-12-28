<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtLeaveAllocations extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtLeaveAllocations::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.people.view';

    protected static string $route = 'ext-leave-allocations';

    protected static string $langKey = 'ext_leave_allocations';

    protected static array $extraColumns = ['status'];
}
