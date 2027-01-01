<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtEventAttendees extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtEventAttendees::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.growth.view';

    protected static string $route = 'ext-event-attendees';

    protected static string $langKey = 'ext_event_attendees';

    protected static array $extraColumns = ['status'];
}
