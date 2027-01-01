<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class SuiteTimesheets extends SorModel
{
    protected $table = 'erp_timesheets';

    protected static string $rootPermission = 'projects.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
