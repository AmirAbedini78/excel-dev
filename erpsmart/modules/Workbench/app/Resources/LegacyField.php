<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class LegacyField extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\LegacyField::class;

    public static string $title = 'label';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'custom_fields.manage';

    protected static string $route = 'legacy-fields';

    protected static string $langKey = 'legacy_fields';
}
