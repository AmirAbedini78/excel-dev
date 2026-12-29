<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class LegacyNote extends SorModel
{
    protected $table = 'notes';

    protected static string $rootPermission = 'notes.view';

    protected static string $companyScope = 'workspace';

    protected $hidden = ['ai_result_json'];
}
