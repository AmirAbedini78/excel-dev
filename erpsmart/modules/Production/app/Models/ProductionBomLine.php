<?php

namespace Modules\Production\Models;

use Modules\AiBridge\Support\SorModel;

class ProductionBomLine extends SorModel
{
    protected $table = 'erp_production_bom_lines';

    protected static string $rootPermission = 'production.view';

    protected $guarded = [];

    public $timestamps = false;
}
