<?php

namespace Modules\Treasury\Models;

use Modules\AiBridge\Support\SorModel;

class CashAccount extends SorModel
{
    protected $table = 'acc_cash_accounts';

    protected $guarded = [];
}
