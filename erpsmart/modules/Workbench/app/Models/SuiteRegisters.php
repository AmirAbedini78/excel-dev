<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class SuiteRegisters extends SorModel
{
    protected $table = 'erp_pos_registers';

    protected static string $rootPermission = 'pos.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
