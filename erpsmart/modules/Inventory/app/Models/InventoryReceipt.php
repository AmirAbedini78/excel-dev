<?php

namespace Modules\Inventory\Models;

use Modules\AiBridge\Support\SorModel;

class InventoryReceipt extends SorModel
{
    protected $table = 'acc_inventory_receipts';

    protected $guarded = [];
}
