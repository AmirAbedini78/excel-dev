<?php

namespace Modules\Purchasing\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Purchasing\Models\PurchaseLine;
use Modules\Users\Models\User;

class PurchaseLinePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, PurchaseLine $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, PurchaseLine::class, 'create');
    }

    public function update(User $user, PurchaseLine $record): bool
    {
        return $this->sorWrite($user, PurchaseLine::class, 'update');
    }

    public function delete(User $user, PurchaseLine $record): bool
    {
        return $this->sorWrite($user, PurchaseLine::class, 'delete');
    }

    public function bulkDelete(User $user, ?PurchaseLine $record = null): bool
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
