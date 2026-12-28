<?php

namespace Modules\Inventory\Models;

use Modules\AiBridge\Support\SorModel;

class StockMovement extends SorModel
{
    protected $table = 'acc_stock_movements';

    protected $guarded = [];
}
