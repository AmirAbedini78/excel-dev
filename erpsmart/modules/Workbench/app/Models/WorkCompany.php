<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class WorkCompany extends SorModel
{
    protected $table = 'companies';

    protected static string $rootPermission = 'companies.view';

    protected static string $companyScope = 'company';

    protected $hidden = ['tax_username', 'insurance_code'];
}
