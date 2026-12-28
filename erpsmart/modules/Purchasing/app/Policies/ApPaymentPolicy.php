<?php

namespace Modules\Purchasing\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Purchasing\Models\ApPayment;
use Modules\Users\Models\User;

class ApPaymentPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ApPayment $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ApPayment $record): bool
    {
        return false;
    }

    public function delete(User $user, ApPayment $record): bool
    {
        return false;
    }

    public function bulkDelete(User $user, ?ApPayment $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('purchasing.view');
    }
}
