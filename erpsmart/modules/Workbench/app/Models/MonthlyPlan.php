<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class MonthlyPlan extends SorModel
{
    protected $table = 'monthly_plans';

    protected static string $rootPermission = 'monthly.view';
}
