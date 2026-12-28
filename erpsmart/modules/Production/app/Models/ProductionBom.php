<?php

namespace Modules\Production\Models;

use Modules\AiBridge\Support\SorModel;

class ProductionBom extends SorModel
{
    protected $table = 'erp_production_boms';

    protected static string $rootPermission = 'production.view';

    protected $guarded = [];

    public $timestamps = false;
}
