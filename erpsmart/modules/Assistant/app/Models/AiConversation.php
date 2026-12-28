<?php

namespace Modules\Assistant\Models;

use Modules\AiBridge\Support\SorModel;

class AiConversation extends SorModel
{
    protected $table = 'ai_conversations';

    protected static string $rootPermission = 'ai.use';

    protected $guarded = [];

    protected static string $companyScope = 'nullable';

    protected static string $ownerColumn = 'user_id';
}
