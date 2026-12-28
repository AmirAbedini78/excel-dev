<?php

namespace Modules\Purchasing\Models;

use Modules\AiBridge\Support\SorModel;

class VendorBillLine extends SorModel
{
    protected $table = 'erp_p2p_vendor_bill_lines';

    protected $guarded = [];

    protected static string $companyScope = 'parent';

    protected static string $companyParentTable = 'erp_p2p_vendor_bills';

    protected static string $companyParentKey = 'bill_id';

    public $timestamps = false;
}
