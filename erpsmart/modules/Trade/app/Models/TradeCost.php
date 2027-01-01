<?php

namespace Modules\Trade\Models;

use Modules\AiBridge\Support\SorModel;

class TradeCost extends SorModel
{
    protected $table = 'acc_trade_costs';

    protected static string $rootPermission = 'trade.view';

    protected $guarded = [];
}
