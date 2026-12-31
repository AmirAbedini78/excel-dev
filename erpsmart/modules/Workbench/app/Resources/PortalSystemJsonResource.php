<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorJsonResource;

class PortalSystemJsonResource extends SorJsonResource
{
    public function toArray($request): array
    {
        $data = parent::toArray($request);
        unset($data['password_enc'], $data['password']);
        if (isset($data['data']) && is_array($data['data'])) {
            unset($data['data']['password_enc'], $data['data']['password']);
        }

        return $data;
    }
}
