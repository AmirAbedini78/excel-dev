<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class SuiteLeave extends SorModel
{
    protected $table = 'erp_leave_requests';

    protected static string $rootPermission = 'hr.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
