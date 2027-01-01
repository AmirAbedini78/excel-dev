<?php

namespace Modules\Workflow\Models;

use Modules\AiBridge\Support\SorModel;

class WorkflowEvent extends SorModel
{
    protected $table = 'erp_workflow_events';

    protected static string $rootPermission = 'workflow.view';

    protected $guarded = [];

    public $timestamps = false;
}
