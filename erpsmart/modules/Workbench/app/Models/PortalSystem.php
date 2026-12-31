<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class PortalSystem extends SorModel
{
    protected $table = 'portal_credentials';

    protected static string $rootPermission = 'systems.view';

    protected $hidden = ['password_enc', 'password'];
}
