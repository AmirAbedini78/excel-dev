<?php

namespace Modules\Workflow\Models;

use Modules\AiBridge\Support\SorModel;

class WorkflowStep extends SorModel
{
    protected $table = 'erp_workflow_steps';

    protected static string $rootPermission = 'workflow.view';

    protected $guarded = [];

    public $timestamps = false;
}
