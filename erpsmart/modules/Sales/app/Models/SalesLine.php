<?php

namespace Modules\Sales\Models;

use Modules\AiBridge\Support\SorModel;

class SalesLine extends SorModel
{
    protected $table = 'acc_sales_lines';

    protected $guarded = [];

    protected static string $companyScope = 'parent';

    protected static string $companyParentTable = 'acc_sales_docs';

    protected static string $companyParentKey = 'sales_doc_id';

    public $timestamps = false;
}
