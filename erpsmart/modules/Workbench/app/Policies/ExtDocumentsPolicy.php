<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtDocuments;

class ExtDocumentsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtDocuments $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtDocuments::class, 'create');
    }

    public function update(User $user, ExtDocuments $record): bool
    {
        return $this->sorWrite($user, ExtDocuments::class, 'update');
    }

    public function delete(User $user, ExtDocuments $record): bool
    {
        return $this->sorWrite($user, ExtDocuments::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtDocuments $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.knowledge.view');
    }
}
