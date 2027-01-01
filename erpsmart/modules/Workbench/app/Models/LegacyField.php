<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class LegacyField extends SorModel
{
    protected $table = 'custom_fields';

    protected static string $rootPermission = 'custom_fields.manage';

    protected static string $companyScope = 'workspace';

    protected static array $visibleWhere = ['active' => 1];
}
