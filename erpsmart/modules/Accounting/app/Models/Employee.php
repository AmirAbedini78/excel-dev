<?php

namespace Modules\Accounting\Models;

use Modules\AiBridge\Support\SorModel;

class Employee extends SorModel
{
    protected $table = 'acc_employees';

    protected static string $rootPermission = 'accounting.payroll.view';

    protected $guarded = [];

    protected $hidden = ['national_id', 'insurance_no', 'iban', 'base_salary', 'extra_json'];
}
