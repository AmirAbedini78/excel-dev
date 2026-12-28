<?php

namespace Modules\Treasury\Models;

use Modules\AiBridge\Support\SorModel;

class CashTransaction extends SorModel
{
    protected $table = 'acc_cash_transactions';

    protected $guarded = [];
}
