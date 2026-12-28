<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtLeaveAllocations extends SorModel
{
    protected $table = 'erp_ext_leave_allocations';

    protected static string $rootPermission = 'enterprise.people.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
