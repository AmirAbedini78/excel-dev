<?php

namespace Modules\Treasury\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Treasury\Models\AccCheck;
use Modules\Users\Models\User;

class AccCheckPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, AccCheck $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AccCheck $record): bool
    {
        return false;
    }

    public function delete(User $user, AccCheck $record): bool
    {
        return false;
    }

    public function bulkDelete(User $user, ?AccCheck $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('accounting.view');
    }
}
