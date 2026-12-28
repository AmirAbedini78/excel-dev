<?php

namespace Modules\Workflow\Models;

use Modules\AiBridge\Support\SorModel;

class WorkflowCase extends SorModel
{
    protected $table = 'erp_workflow_cases';

    protected static string $rootPermission = 'workflow.view';

    protected $guarded = [];
}
