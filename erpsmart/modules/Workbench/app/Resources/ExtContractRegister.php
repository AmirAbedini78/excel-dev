<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtContractRegister extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtContractRegister::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.knowledge.view';

    protected static string $route = 'ext-contract-register';

    protected static string $langKey = 'ext_contract_register';

    protected static array $extraColumns = ['status'];
}
