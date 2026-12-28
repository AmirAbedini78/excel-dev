<?php

namespace Modules\Assistant\Models;

use Modules\AiBridge\Support\SorModel;

class AiRagSource extends SorModel
{
    protected $table = 'ai_rag_sources';

    protected static string $rootPermission = 'ai.rag.retrieve';

    protected $guarded = [];

    protected static string $companyScope = 'nullable';

    protected $hidden = ['uri', 'checksum', 'metadata_json'];
}
