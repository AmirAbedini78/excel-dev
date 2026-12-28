<?php

namespace Modules\Sales\Models;

use Modules\AiBridge\Support\SorModel;

class SalesDeliveryLine extends SorModel
{
    protected $table = 'acc_sales_delivery_lines';

    protected $guarded = [];

    protected static string $companyScope = 'parent';

    protected static string $companyParentTable = 'acc_sales_deliveries';

    protected static string $companyParentKey = 'delivery_id';

    public $timestamps = false;
}
