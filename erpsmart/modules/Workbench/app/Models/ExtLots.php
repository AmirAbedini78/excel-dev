<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtLots extends SorModel
{
    protected $table = 'erp_ext_lots';

    protected static string $rootPermission = 'enterprise.warehouse.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
