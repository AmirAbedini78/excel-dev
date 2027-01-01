<?php

namespace Modules\Workbench\Models;

use Modules\AiBridge\Support\SorModel;

class ExtKnowledgeArticles extends SorModel
{
    protected $table = 'erp_ext_knowledge_articles';

    protected static string $rootPermission = 'enterprise.knowledge.view';

    protected static array $visibleWhere = ['is_archived' => 0];
}
