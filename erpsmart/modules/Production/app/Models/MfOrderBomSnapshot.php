<?php

namespace Modules\Production\Models;

use Modules\AiBridge\Support\SorModel;

class MfOrderBomSnapshot extends SorModel
{
    protected $table = 'erp_mf_order_bom_snapshot';

    protected static string $rootPermission = 'production.view';

    protected $guarded = [];

    public $timestamps = false;
}
