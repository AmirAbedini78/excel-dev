<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class SuiteExpenses extends SorModel
{
    protected $table = 'erp_expense_claims';

    protected static string $rootPermission = 'expenses.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
