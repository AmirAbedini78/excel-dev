<?php

namespace Modules\Inventory\Models;

use Modules\AiBridge\Support\SorModel;

class InventoryDoc extends SorModel
{
    protected $table = 'acc_inventory_docs';

    protected $guarded = [];
}
