<?php

namespace Modules\Purchasing\Models;

use Modules\AiBridge\Support\SorModel;

class PurchaseDoc extends SorModel
{
    protected $table = 'acc_purchase_docs';

    protected $guarded = [];
}
