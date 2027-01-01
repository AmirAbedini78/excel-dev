<?php

namespace Modules\Purchasing\Models;

use Modules\AiBridge\Support\SorModel;

class PurchaseLine extends SorModel
{
    protected $table = 'acc_purchase_lines';

    protected $guarded = [];

    protected static string $companyScope = 'parent';

    protected static string $companyParentTable = 'acc_purchase_docs';

    protected static string $companyParentKey = 'purchase_doc_id';
}
