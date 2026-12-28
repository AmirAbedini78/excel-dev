<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtDocuments extends SorModel
{
    protected $table = 'erp_ext_documents';

    protected static string $rootPermission = 'enterprise.knowledge.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
