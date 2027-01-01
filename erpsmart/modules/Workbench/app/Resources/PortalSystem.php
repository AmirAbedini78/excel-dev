<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;
use Modules\Core\Http\Requests\ResourceRequest;

class PortalSystem extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\PortalSystem::class;

    public static string $title = 'portal_key';

    public static ?string $icon = 'Key';

    protected static string $permission = 'systems.view';

    protected static string $route = 'portal-systems';

    protected static string $langKey = 'portal_systems';

    protected static array $extraColumns = ['username', 'notes'];

    public function jsonResource(): string
    {
        return PortalSystemJsonResource::class;
    }

    public function fields(ResourceRequest $request): array
    {
        $fields = parent::fields($request);
        foreach ($fields as $field) {
            if (in_array($field->attribute, ['password', 'password_enc'], true)) {
                $field->resolveUsing(fn () => '');
                $field->hideFromIndex()->excludeFromExport()->excludeFromSettings()->searchable(false);
                $field->excludeFromIndexQuery = true;
            }
        }

        return $fields;
    }
}
