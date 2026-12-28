<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtSurveyResponses extends SorModel
{
    protected $table = 'erp_ext_survey_responses';

    protected static string $rootPermission = 'enterprise.growth.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
