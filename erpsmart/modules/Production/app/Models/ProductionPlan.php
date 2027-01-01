<?php

namespace Modules\Production\Models;

use Modules\AiBridge\Support\SorModel;

class ProductionPlan extends SorModel
{
    protected $table = 'erp_production_plans';

    protected static string $rootPermission = 'production.view';

    protected $guarded = [];

    public $timestamps = false;
}
