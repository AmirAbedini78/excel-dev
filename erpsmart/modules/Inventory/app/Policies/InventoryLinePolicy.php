<?php

namespace Modules\Inventory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Inventory\Models\InventoryLine;
use Modules\Users\Models\User;

class InventoryLinePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, InventoryLine $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, InventoryLine::class, 'create');
    }

    public function update(User $user, InventoryLine $record): bool
    {
        return $this->sorWrite($user, InventoryLine::class, 'update');
    }

    public function delete(User $user, InventoryLine $record): bool
    {
        return $this->sorWrite($user, InventoryLine::class, 'delete');
    }

    public function bulkDelete(User $user, ?InventoryLine $record = null): bool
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
