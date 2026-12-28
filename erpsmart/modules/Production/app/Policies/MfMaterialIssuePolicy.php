<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\MfMaterialIssue;
use Modules\Users\Models\User;

class MfMaterialIssuePolicy
{
    use HandlesAuthorization;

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
        return false;
    }

    public function update(User $user, MfMaterialIssue $record): bool
    {
        return false;
    }

    public function delete(User $user, MfMaterialIssue $record): bool
    {
        return false;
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
