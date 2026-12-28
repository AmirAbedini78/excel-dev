<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtKnowledgeArticles;

class ExtKnowledgeArticlesPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtKnowledgeArticles $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtKnowledgeArticles::class, 'create');
    }

    public function update(User $user, ExtKnowledgeArticles $record): bool
    {
        return $this->sorWrite($user, ExtKnowledgeArticles::class, 'update');
    }

    public function delete(User $user, ExtKnowledgeArticles $record): bool
    {
        return $this->sorWrite($user, ExtKnowledgeArticles::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtKnowledgeArticles $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.knowledge.view');
    }
}
