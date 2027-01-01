<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\MfMaterialIssue;
use Modules\Users\Models\User;

class MfMaterialIssuePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, MfMaterialIssue $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, MfMaterialIssue::class, 'create');
    }

    public function update(User $user, MfMaterialIssue $record): bool
    {
        return $this->sorWrite($user, MfMaterialIssue::class, 'update');
    }

    public function delete(User $user, MfMaterialIssue $record): bool
    {
        return $this->sorWrite($user, MfMaterialIssue::class, 'delete');
    }

    public function bulkDelete(User $user, ?MfMaterialIssue $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('production.view');
    }
}
