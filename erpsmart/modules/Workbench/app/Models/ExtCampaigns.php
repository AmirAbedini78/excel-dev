<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtCampaigns extends SorModel
{
    protected $table = 'erp_ext_campaigns';

    protected static string $rootPermission = 'enterprise.growth.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
