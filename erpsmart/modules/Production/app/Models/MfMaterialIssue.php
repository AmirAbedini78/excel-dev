<?php

namespace Modules\Production\Models;

use Modules\AiBridge\Support\SorModel;

class MfMaterialIssue extends SorModel
{
    protected $table = 'erp_mf_material_issues';

    protected static string $rootPermission = 'production.view';

    protected $guarded = [];

    public $timestamps = false;
}
