<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class DailyPlan extends SorModel
{
    protected $table = 'daily_plans';

    protected static string $rootPermission = 'daily.view';
}
