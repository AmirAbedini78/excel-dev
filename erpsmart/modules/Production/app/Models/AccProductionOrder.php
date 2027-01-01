<?php

namespace Modules\Production\Models;

use Modules\AiBridge\Support\SorModel;

class AccProductionOrder extends SorModel
{
    protected $table = 'acc_production_orders';

    protected static string $rootPermission = 'accounting.production.view';

    protected $guarded = [];
}
