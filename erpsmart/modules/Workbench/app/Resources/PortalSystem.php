<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class PortalSystem extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\PortalSystem::class;

    public static string $title = 'portal_key';

    public static ?string $icon = 'Key';

    protected static string $permission = 'systems.view';

    protected static string $route = 'portal-systems';

    protected static string $langKey = 'portal_systems';

    protected static array $extraColumns = ['username', 'notes'];
}
