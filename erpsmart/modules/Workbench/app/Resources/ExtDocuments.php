<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtDocuments extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtDocuments::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.knowledge.view';

    protected static string $route = 'ext-documents';

    protected static string $langKey = 'ext_documents';

    protected static array $extraColumns = ['status'];
}
