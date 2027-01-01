<?php

namespace Modules\Accounting\Models;

use Modules\AiBridge\Support\SorModel;

class TaxSubmission extends SorModel
{
    protected $table = 'acc_tax_submissions';

    protected static string $rootPermission = 'accounting.view';

    protected $guarded = [];

    protected $hidden = ['request_json', 'response_json'];
}
