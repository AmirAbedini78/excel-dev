<?php

namespace Modules\Workflow\Models;

use Modules\AiBridge\Support\SorModel;

class WorkflowDefinition extends SorModel
{
    protected $table = 'erp_workflow_definitions';

    protected static string $rootPermission = 'workflow.view';

    protected $guarded = [];
}
