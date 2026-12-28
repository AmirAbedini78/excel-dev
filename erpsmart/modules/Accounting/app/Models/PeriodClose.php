<?php

namespace Modules\Accounting\Models;

use Modules\AiBridge\Support\SorModel;

class PeriodClose extends SorModel
{
    protected $table = 'acc_period_closes';

    protected static string $rootPermission = 'accounting.view';

    protected $guarded = [];
}
