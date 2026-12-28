<?php

namespace Modules\Accounting\Models;

use Modules\AiBridge\Support\SorModel;

class PayrollLine extends SorModel
{
    protected $table = 'acc_payroll_lines';

    protected static string $rootPermission = 'accounting.payroll.view';

    protected $guarded = [];

    protected static string $companyScope = 'parent';

    protected static string $companyParentTable = 'acc_payroll_runs';

    protected static string $companyParentKey = 'payroll_run_id';

    public $timestamps = false;
}
