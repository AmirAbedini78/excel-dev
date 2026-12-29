<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class LegacyLibrary extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\LegacyLibrary::class;

    public static string $title = 'original_name';

    public static ?string $icon = 'Folder';

    protected static string $permission = 'files.view';

    protected static bool $reportOnly = true;

    protected static string $route = 'legacy-library';

    protected static string $langKey = 'legacy_library';

    protected static array $extraColumns = ['title', 'folder', 'mime_type', 'size_bytes'];
}
