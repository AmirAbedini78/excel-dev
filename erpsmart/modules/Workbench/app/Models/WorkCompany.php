<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class WorkCompany extends SorModel
{
    protected $table = 'companies';

    protected static string $rootPermission = 'companies.view';

    // Original workbench company master is workspace-scoped. Mapped actor remains required.
    protected static string $companyScope = 'workspace';

    protected $hidden = ['tax_username', 'insurance_code'];
}
