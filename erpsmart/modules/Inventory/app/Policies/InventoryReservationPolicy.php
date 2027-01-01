<?php

namespace Modules\Inventory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Inventory\Models\InventoryReservation;
use Modules\Users\Models\User;

class InventoryReservationPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, InventoryReservation $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, InventoryReservation::class, 'create');
    }

    public function update(User $user, InventoryReservation $record): bool
    {
        return $this->sorWrite($user, InventoryReservation::class, 'update');
    }

    public function delete(User $user, InventoryReservation $record): bool
    {
        return $this->sorWrite($user, InventoryReservation::class, 'delete');
    }

    public function bulkDelete(User $user, ?InventoryReservation $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('inventory.view');
    }
}
