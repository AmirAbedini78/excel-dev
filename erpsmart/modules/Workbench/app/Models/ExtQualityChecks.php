<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtQualityChecks extends SorModel
{
    protected $table = 'erp_ext_quality_checks';

    protected static string $rootPermission = 'enterprise.factory.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
