<?php

namespace Modules\Accounting\Models;

use Modules\AiBridge\Support\SorModel;

class FixedAsset extends SorModel
{
    protected $table = 'acc_fixed_assets';

    protected static string $rootPermission = 'accounting.assets.view';

    protected $guarded = [];
}
