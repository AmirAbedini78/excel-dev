<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtSignatureRequests extends SorModel
{
    protected $table = 'erp_ext_signature_requests';

    protected static string $rootPermission = 'enterprise.knowledge.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
