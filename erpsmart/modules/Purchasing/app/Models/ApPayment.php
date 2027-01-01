<?php

namespace Modules\Purchasing\Models;

use Modules\AiBridge\Support\SorModel;

class ApPayment extends SorModel
{
    protected $table = 'erp_ap_payments';

    protected $guarded = [];
}
