<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtVisitors extends SorModel
{
    protected $table = 'erp_ext_visitors';

    protected static string $rootPermission = 'enterprise.governance.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
