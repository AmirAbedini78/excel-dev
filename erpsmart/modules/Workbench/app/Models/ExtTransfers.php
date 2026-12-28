<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtTransfers extends SorModel
{
    protected $table = 'erp_ext_transfers';

    protected static string $rootPermission = 'enterprise.warehouse.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
