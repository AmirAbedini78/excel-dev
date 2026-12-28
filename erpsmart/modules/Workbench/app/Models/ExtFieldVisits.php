<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtFieldVisits extends SorModel
{
    protected $table = 'erp_ext_field_visits';

    protected static string $rootPermission = 'enterprise.service.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
