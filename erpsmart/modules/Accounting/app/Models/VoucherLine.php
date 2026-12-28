<?php

namespace Modules\Accounting\Models;

use Modules\AiBridge\Support\SorModel;

class VoucherLine extends SorModel
{
    protected $table = 'acc_voucher_lines';

    protected $guarded = [];

    protected static string $companyScope = 'parent';

    protected static string $companyParentTable = 'acc_vouchers';

    protected static string $companyParentKey = 'voucher_id';
}
