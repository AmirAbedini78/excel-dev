<?php

namespace Modules\Production\Models;

use Modules\AiBridge\Support\SorModel;

class AccBom extends SorModel
{
    protected $table = 'acc_boms';

    protected static string $rootPermission = 'accounting.production.view';

    protected $guarded = [];
}
