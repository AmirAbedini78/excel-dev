<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class SuiteCartLines extends SorModel
{
    protected $table = 'erp_pos_cart_lines';

    protected static string $rootPermission = 'pos.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
