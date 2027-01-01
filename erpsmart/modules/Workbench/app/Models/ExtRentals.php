<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtRentals extends SorModel
{
    protected $table = 'erp_ext_rentals';

    protected static string $rootPermission = 'enterprise.commerce.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
