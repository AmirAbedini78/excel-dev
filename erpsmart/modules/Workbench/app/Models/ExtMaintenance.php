<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtMaintenance extends SorModel
{
    protected $table = 'erp_ext_maintenance';

    protected static string $rootPermission = 'enterprise.factory.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
