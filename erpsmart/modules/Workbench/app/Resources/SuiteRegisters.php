<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class SuiteRegisters extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\SuiteRegisters::class;

    public static string $title = 'name';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'pos.view';

    protected static string $route = 'suite-registers';

    protected static string $langKey = 'suite_registers';
}
