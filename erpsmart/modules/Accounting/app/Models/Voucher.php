<?php

namespace Modules\Accounting\Models;

use Modules\AiBridge\Support\SorModel;

class Voucher extends SorModel
{
    protected $table = 'acc_vouchers';

    protected $guarded = [];
}
