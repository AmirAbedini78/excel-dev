<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtRepairOrders extends SorModel
{
    protected $table = 'erp_ext_repair_orders';

    protected static string $rootPermission = 'enterprise.service.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
