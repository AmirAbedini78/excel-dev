<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class SuiteAttendance extends SorModel
{
    protected $table = 'erp_attendance';

    protected static string $rootPermission = 'hr.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
