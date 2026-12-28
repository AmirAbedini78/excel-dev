<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtReorderRules extends SorModel
{
    protected $table = 'erp_ext_reorder_rules';

    protected static string $rootPermission = 'enterprise.warehouse.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
