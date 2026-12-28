<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtWorkOrders extends SorModel
{
    protected $table = 'erp_ext_work_orders';

    protected static string $rootPermission = 'enterprise.factory.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
