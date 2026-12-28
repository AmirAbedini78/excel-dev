<?php

namespace Modules\Inventory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Inventory\Models\InventoryPosition;
use Modules\Users\Models\User;

class InventoryPositionPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, InventoryPosition $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, InventoryPosition::class, 'create');
    }

    public function update(User $user, InventoryPosition $record): bool
    {
        return $this->sorWrite($user, InventoryPosition::class, 'update');
    }

    public function delete(User $user, InventoryPosition $record): bool
    {
        return $this->sorWrite($user, InventoryPosition::class, 'delete');
    }

    public function bulkDelete(User $user, ?InventoryPosition $record = null): bool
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
