<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtSurveyResponses extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtSurveyResponses::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.growth.view';

    protected static string $route = 'ext-survey-responses';

    protected static string $langKey = 'ext_survey_responses';

    protected static array $extraColumns = ['status'];
}
