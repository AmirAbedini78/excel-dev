<?php

namespace Modules\Assistant\Models;

use Modules\AiBridge\Support\SorModel;

class AiJob extends SorModel
{
    protected $table = 'ai_jobs';

    protected static string $rootPermission = 'ai.use';

    protected $guarded = [];

    protected static string $companyScope = 'nullable';

    protected static string $ownerColumn = 'requested_by';

    protected $hidden = ['lease_hash', 'prompt', 'result_text', 'result_json', 'error_text', 'context_json'];
}
