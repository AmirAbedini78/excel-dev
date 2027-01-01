<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class SuiteTickets extends SorModel
{
    protected $table = 'erp_service_tickets';

    protected static string $rootPermission = 'service.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
