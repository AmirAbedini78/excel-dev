<?php

namespace Modules\Inventory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Inventory\Models\InventoryPosition;
use Modules\Users\Models\User;

class InventoryPositionPolicy
{
    use HandlesAuthorization;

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
        return false;
    }

    public function update(User $user, InventoryPosition $record): bool
    {
        return false;
    }

    public function delete(User $user, InventoryPosition $record): bool
    {
        return false;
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
