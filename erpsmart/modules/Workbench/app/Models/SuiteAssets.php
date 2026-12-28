<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class SuiteAssets extends SorModel
{
    protected $table = 'erp_fixed_assets';

    protected static string $rootPermission = 'assets.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
