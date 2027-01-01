<?php

namespace Modules\Accounting\Models;

use Modules\AiBridge\Support\SorModel;

class PayrollRun extends SorModel
{
    protected $table = 'acc_payroll_runs';

    protected static string $rootPermission = 'accounting.payroll.view';

    protected $guarded = [];
}
