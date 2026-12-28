<?php

namespace Modules\Inventory\Models;

use Modules\AiBridge\Support\SorModel;

class InventoryReservation extends SorModel
{
    protected $table = 'acc_inventory_reservations';

    protected $guarded = [];
}
