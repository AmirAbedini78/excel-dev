<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtSubscriptions extends SorModel
{
    protected $table = 'erp_ext_subscriptions';

    protected static string $rootPermission = 'enterprise.commerce.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
