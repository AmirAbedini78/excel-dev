<?php

namespace Modules\Treasury\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Treasury\Models\CashAccount;
use Modules\Users\Models\User;

class CashAccountPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, CashAccount $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, CashAccount $record): bool
    {
        return false;
    }

    public function delete(User $user, CashAccount $record): bool
    {
        return false;
    }

    public function bulkDelete(User $user, ?CashAccount $record = null): bool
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
