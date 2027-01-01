<?php

namespace Modules\Trade\Models;

use Modules\AiBridge\Support\SorModel;

class TradeShipment extends SorModel
{
    protected $table = 'acc_trade_shipments';

    protected static string $rootPermission = 'trade.view';

    protected $guarded = [];
}
