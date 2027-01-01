<?php

namespace Modules\Production\Models;

use Modules\AiBridge\Support\SorModel;

class MfFgReceipt extends SorModel
{
    protected $table = 'erp_mf_fg_receipts';

    protected static string $rootPermission = 'production.view';

    protected $guarded = [];

    public $timestamps = false;
}
