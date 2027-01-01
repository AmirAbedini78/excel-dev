<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\MfFgReceipt;
use Modules\Users\Models\User;

class MfFgReceiptPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, MfFgReceipt $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, MfFgReceipt::class, 'create');
    }

    public function update(User $user, MfFgReceipt $record): bool
    {
        return $this->sorWrite($user, MfFgReceipt::class, 'update');
    }

    public function delete(User $user, MfFgReceipt $record): bool
    {
        return $this->sorWrite($user, MfFgReceipt::class, 'delete');
    }

    public function bulkDelete(User $user, ?MfFgReceipt $record = null): bool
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
