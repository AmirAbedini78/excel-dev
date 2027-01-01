<?php

namespace Modules\Sales\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Sales\Models\SalesDeliveryLine;
use Modules\Users\Models\User;

class SalesDeliveryLinePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, SalesDeliveryLine $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, SalesDeliveryLine::class, 'create');
    }

    public function update(User $user, SalesDeliveryLine $record): bool
    {
        return $this->sorWrite($user, SalesDeliveryLine::class, 'update');
    }

    public function delete(User $user, SalesDeliveryLine $record): bool
    {
        return $this->sorWrite($user, SalesDeliveryLine::class, 'delete');
    }

    public function bulkDelete(User $user, ?SalesDeliveryLine $record = null): bool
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
