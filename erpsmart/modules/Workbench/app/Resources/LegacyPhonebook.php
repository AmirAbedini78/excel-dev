<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class LegacyPhonebook extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\LegacyPhonebook::class;

    public static string $title = 'person_name';

    public static ?string $icon = 'Phone';

    protected static string $permission = 'phonebook.view';

    protected static bool $reportOnly = true;

    protected static string $route = 'legacy-phonebook';

    protected static string $langKey = 'legacy_phonebook';

    protected static array $extraColumns = ['organization_name', 'phone_number', 'contact_type', 'followup_date', 'notes'];
}
