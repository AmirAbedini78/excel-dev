<?php

namespace Modules\Accounting\Models;

use Modules\AiBridge\Support\SorModel;

class AssetEvent extends SorModel
{
    protected $table = 'acc_asset_events';

    protected static string $rootPermission = 'accounting.assets.view';

    protected $guarded = [];

    public $timestamps = false;
}
