<?php

namespace Modules\Inventory\Models;

use Modules\AiBridge\Support\SorModel;

class InventoryReceiptLine extends SorModel
{
    protected $table = 'acc_inventory_receipt_lines';

    protected $guarded = [];

    protected static string $companyScope = 'parent';

    protected static string $companyParentTable = 'acc_inventory_receipts';

    protected static string $companyParentKey = 'receipt_id';

    public $timestamps = false;
}
