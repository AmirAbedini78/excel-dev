<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtCountLines extends SorModel
{
    protected $table = 'erp_ext_count_lines';

    protected static string $rootPermission = 'enterprise.warehouse.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
