<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtVendorRfqs extends SorModel
{
    protected $table = 'erp_ext_vendor_rfqs';

    protected static string $rootPermission = 'enterprise.commerce.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
