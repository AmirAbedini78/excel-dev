<?php

namespace Modules\MasterData\Models;

use Modules\AiBridge\Support\SorModel;

class FiscalYear extends SorModel
{
    protected $table = 'acc_fiscal_years';

    protected $guarded = [];
}
