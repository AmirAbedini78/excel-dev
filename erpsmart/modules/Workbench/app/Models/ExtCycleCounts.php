<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtCycleCounts extends SorModel
{
    protected $table = 'erp_ext_cycle_counts';

    protected static string $rootPermission = 'enterprise.warehouse.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
