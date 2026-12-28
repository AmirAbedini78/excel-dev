<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\MfMaterialIssueLine;
use Modules\Users\Models\User;

class MfMaterialIssueLinePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, MfMaterialIssueLine $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, MfMaterialIssueLine::class, 'create');
    }

    public function update(User $user, MfMaterialIssueLine $record): bool
    {
        return $this->sorWrite($user, MfMaterialIssueLine::class, 'update');
    }

    public function delete(User $user, MfMaterialIssueLine $record): bool
    {
        return $this->sorWrite($user, MfMaterialIssueLine::class, 'delete');
    }

    public function bulkDelete(User $user, ?MfMaterialIssueLine $record = null): bool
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
