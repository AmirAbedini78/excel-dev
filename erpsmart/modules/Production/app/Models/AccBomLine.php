<?php

namespace Modules\Production\Models;

use Modules\AiBridge\Support\SorModel;

class AccBomLine extends SorModel
{
    protected $table = 'acc_bom_lines';

    protected static string $rootPermission = 'accounting.production.view';

    protected $guarded = [];

    protected static string $companyScope = 'parent';

    protected static string $companyParentTable = 'acc_boms';

    protected static string $companyParentKey = 'bom_id';

    public $timestamps = false;
}
