<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class LegacyNote extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\LegacyNote::class;

    public static string $title = 'title';

    public static ?string $icon = 'PencilSquare';

    protected static string $permission = 'notes.view';

    protected static bool $reportOnly = true;

    protected static string $route = 'legacy-notes';

    protected static string $langKey = 'legacy_notes';

    protected static array $extraColumns = ['body', 'pinned', 'priority'];
}
