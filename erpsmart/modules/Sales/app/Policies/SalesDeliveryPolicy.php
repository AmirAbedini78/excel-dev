<?php

namespace Modules\Sales\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Sales\Models\SalesDelivery;
use Modules\Users\Models\User;

class SalesDeliveryPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, SalesDelivery $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, SalesDelivery::class, 'create');
    }

    public function update(User $user, SalesDelivery $record): bool
    {
        return $this->sorWrite($user, SalesDelivery::class, 'update');
    }

    public function delete(User $user, SalesDelivery $record): bool
    {
        return $this->sorWrite($user, SalesDelivery::class, 'delete');
    }

    public function bulkDelete(User $user, ?SalesDelivery $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('sales.view');
    }
}
