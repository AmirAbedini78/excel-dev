<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtWorkCenters extends SorModel
{
    protected $table = 'erp_ext_work_centers';

    protected static string $rootPermission = 'enterprise.factory.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
