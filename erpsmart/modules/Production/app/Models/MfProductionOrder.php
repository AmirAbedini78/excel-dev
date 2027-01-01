<?php

namespace Modules\Production\Models;

use Modules\AiBridge\Support\SorModel;

class MfProductionOrder extends SorModel
{
    protected $table = 'erp_mf_production_orders';

    protected static string $rootPermission = 'production.view';

    protected $guarded = [];
}
