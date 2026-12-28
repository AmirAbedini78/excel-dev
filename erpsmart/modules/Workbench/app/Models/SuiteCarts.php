<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class SuiteCarts extends SorModel
{
    protected $table = 'erp_pos_carts';

    protected static string $rootPermission = 'pos.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
