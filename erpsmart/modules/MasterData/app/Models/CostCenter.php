<?php

namespace Modules\MasterData\Models;

use Modules\AiBridge\Support\SorModel;

class CostCenter extends SorModel
{
    protected $table = 'acc_cost_centers';

    protected $guarded = [];
}
