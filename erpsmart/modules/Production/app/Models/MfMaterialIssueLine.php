<?php

namespace Modules\Production\Models;

use Modules\AiBridge\Support\SorModel;

class MfMaterialIssueLine extends SorModel
{
    protected $table = 'erp_mf_material_issue_lines';

    protected static string $rootPermission = 'production.view';

    protected $guarded = [];

    public $timestamps = false;
}
