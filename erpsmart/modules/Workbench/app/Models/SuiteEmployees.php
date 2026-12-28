<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class SuiteEmployees extends SorModel
{
    protected $table = 'erp_employees';

    protected static string $rootPermission = 'hr.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
