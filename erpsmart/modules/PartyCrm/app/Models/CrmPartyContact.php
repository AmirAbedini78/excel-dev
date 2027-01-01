<?php

namespace Modules\PartyCrm\Models;

use Modules\AiBridge\Support\SorModel;

class CrmPartyContact extends SorModel
{
    protected $table = 'crm_party_contacts';

    protected static string $rootPermission = 'crm.view';

    protected $guarded = [];
}
