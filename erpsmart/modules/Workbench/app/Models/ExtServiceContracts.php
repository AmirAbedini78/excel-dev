<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtServiceContracts extends SorModel
{
    protected $table = 'erp_ext_service_contracts';

    protected static string $rootPermission = 'enterprise.service.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
