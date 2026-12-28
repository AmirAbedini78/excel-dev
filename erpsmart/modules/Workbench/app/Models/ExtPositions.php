<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtPositions extends SorModel
{
    protected $table = 'erp_ext_positions';

    protected static string $rootPermission = 'enterprise.people.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
