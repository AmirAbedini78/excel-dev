<?php

namespace Modules\Production\Models;

use Modules\AiBridge\Support\SorModel;

class MfScrapEvent extends SorModel
{
    protected $table = 'erp_mf_scrap_events';

    protected static string $rootPermission = 'production.view';

    protected $guarded = [];

    public $timestamps = false;
}
