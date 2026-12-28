<?php

namespace Modules\Trade\Models;

use Modules\AiBridge\Support\SorModel;

class TradeMilestone extends SorModel
{
    protected $table = 'acc_trade_milestones';

    protected static string $rootPermission = 'trade.view';

    protected $guarded = [];
}
