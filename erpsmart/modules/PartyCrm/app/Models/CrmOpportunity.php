<?php

namespace Modules\PartyCrm\Models;

use Modules\AiBridge\Support\SorModel;

class CrmOpportunity extends SorModel
{
    protected $table = 'crm_opportunities';

    protected static string $rootPermission = 'crm.view';

    protected $guarded = [];
}
