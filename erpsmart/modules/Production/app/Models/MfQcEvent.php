<?php

namespace Modules\Production\Models;

use Modules\AiBridge\Support\SorModel;

class MfQcEvent extends SorModel
{
    protected $table = 'erp_mf_qc_events';

    protected static string $rootPermission = 'production.view';

    protected $guarded = [];

    public $timestamps = false;
}
