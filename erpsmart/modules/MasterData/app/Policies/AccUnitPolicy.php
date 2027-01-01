<?php

namespace Modules\MasterData\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\MasterData\Models\AccUnit;
use Modules\Users\Models\User;

class AccUnitPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, AccUnit $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, AccUnit::class, 'create');
    }

    public function update(User $user, AccUnit $record): bool
    {
        return $this->sorWrite($user, AccUnit::class, 'update');
    }

    public function delete(User $user, AccUnit $record): bool
    {
        return $this->sorWrite($user, AccUnit::class, 'delete');
    }

    public function bulkDelete(User $user, ?AccUnit $record = null): bool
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
