<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class SuiteExpenses extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\SuiteExpenses::class;

    public static string $title = 'category';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'expenses.view';

    protected static string $route = 'suite-expenses';

    protected static string $langKey = 'suite_expenses';

    protected static array $extraColumns = ['status'];
}
