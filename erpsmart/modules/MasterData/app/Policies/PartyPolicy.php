<?php

namespace Modules\MasterData\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\MasterData\Models\Party;
use Modules\Users\Models\User;

class PartyPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, Party $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Party $record): bool
    {
        return false;
    }

    public function delete(User $user, Party $record): bool
    {
        return false;
    }

    public function bulkDelete(User $user, ?Party $record = null): bool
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
