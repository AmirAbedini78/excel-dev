<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtContractRegister extends SorModel
{
    protected $table = 'erp_ext_contract_register';

    protected static string $rootPermission = 'enterprise.knowledge.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
