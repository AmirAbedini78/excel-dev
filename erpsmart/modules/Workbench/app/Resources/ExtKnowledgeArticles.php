<?php

namespace Modules\Workbench\Resources;

use Modules\AiBridge\Resources\SorCatalogResource;

class ExtKnowledgeArticles extends SorCatalogResource
{
    public static string $model = \Modules\Workbench\Models\ExtKnowledgeArticles::class;

    public static string $title = 'title';

    public static ?string $icon = 'Collection';

    protected static string $permission = 'enterprise.knowledge.view';

    protected static string $route = 'ext-knowledge-articles';

    protected static string $langKey = 'ext_knowledge_articles';

    protected static array $extraColumns = ['status'];
}
