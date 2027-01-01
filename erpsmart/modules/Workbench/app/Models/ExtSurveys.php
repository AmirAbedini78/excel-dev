<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtSurveys extends SorModel
{
    protected $table = 'erp_ext_surveys';

    protected static string $rootPermission = 'enterprise.growth.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
