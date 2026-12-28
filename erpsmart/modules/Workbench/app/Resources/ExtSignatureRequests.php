<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtSignatureRequests extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtSignatureRequests::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.knowledge.view';

    protected static string $route = 'ext-signature-requests';

    protected static string $langKey = 'ext_signature_requests';

    protected static array $extraColumns = ['status'];
}
