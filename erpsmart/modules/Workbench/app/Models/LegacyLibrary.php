<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class LegacyLibrary extends SorModel
{
    protected $table = 'library_files';

    protected static string $rootPermission = 'files.view';

    protected static string $companyScope = 'workspace';

    protected static array $visibleWhere = ['status' => 'active'];

    protected $hidden = ['storage_path', 'sha256'];
}
