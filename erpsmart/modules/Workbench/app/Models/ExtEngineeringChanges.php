<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtEngineeringChanges extends SorModel
{
    protected $table = 'erp_ext_engineering_changes';

    protected static string $rootPermission = 'enterprise.factory.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
