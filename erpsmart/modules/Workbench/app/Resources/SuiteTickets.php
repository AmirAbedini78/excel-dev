<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class SuiteTickets extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\SuiteTickets::class;

    public static string $title = 'subject';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'service.view';

    protected static string $route = 'suite-tickets';

    protected static string $langKey = 'suite_tickets';
}
