<?php

namespace Modules\Production\Models;

use Modules\AiBridge\Support\SorModel;

class MfWorkOp extends SorModel
{
    protected $table = 'erp_mf_work_ops';

    protected static string $rootPermission = 'production.view';

    protected $guarded = [];

    public $timestamps = false;
}
