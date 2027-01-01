<?php

namespace Modules\MasterData\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\MasterData\Models\AccProject;
use Modules\Users\Models\User;

class AccProjectPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, AccProject $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, AccProject::class, 'create');
    }

    public function update(User $user, AccProject $record): bool
    {
        return $this->sorWrite($user, AccProject::class, 'update');
    }

    public function delete(User $user, AccProject $record): bool
    {
        return $this->sorWrite($user, AccProject::class, 'delete');
    }

    public function bulkDelete(User $user, ?AccProject $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('accounting.master.view');
    }
}
