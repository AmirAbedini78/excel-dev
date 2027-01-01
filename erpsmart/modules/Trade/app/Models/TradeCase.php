<?php

namespace Modules\Trade\Models;

use Modules\AiBridge\Support\SorModel;

class TradeCase extends SorModel
{
    protected $table = 'acc_trade_cases';

    protected static string $rootPermission = 'trade.view';

    protected $guarded = [];
}
