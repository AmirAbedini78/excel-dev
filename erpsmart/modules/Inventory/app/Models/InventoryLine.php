<?php

namespace Modules\Inventory\Models;

use Modules\AiBridge\Support\SorModel;

class InventoryLine extends SorModel
{
    protected $table = 'acc_inventory_lines';

    protected $guarded = [];

    protected static string $companyScope = 'parent';

    protected static string $companyParentTable = 'acc_inventory_docs';

    protected static string $companyParentKey = 'inventory_doc_id';

    public $timestamps = false;
}
