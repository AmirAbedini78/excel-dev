<?php

namespace Modules\Purchasing\Models;

use Modules\AiBridge\Support\SorModel;

class VendorBill extends SorModel
{
    protected $table = 'erp_p2p_vendor_bills';

    protected $guarded = [];
}
