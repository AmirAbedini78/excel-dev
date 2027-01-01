<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtEvents extends SorModel
{
    protected $table = 'erp_ext_business_events';

    protected static string $rootPermission = 'enterprise.growth.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
