<?php

namespace Modules\PartyCrm\Models;

use Modules\AiBridge\Support\SorModel;

class CrmActivity extends SorModel
{
    protected $table = 'crm_activities';

    protected static string $rootPermission = 'crm.view';

    protected $guarded = [];
}
