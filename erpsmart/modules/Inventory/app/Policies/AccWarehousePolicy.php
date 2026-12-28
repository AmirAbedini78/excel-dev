<?php

namespace Modules\Inventory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Inventory\Models\AccWarehouse;
use Modules\Users\Models\User;

class AccWarehousePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, AccWarehouse $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, AccWarehouse::class, 'create');
    }

    public function update(User $user, AccWarehouse $record): bool
    {
        return $this->sorWrite($user, AccWarehouse::class, 'update');
    }

    public function delete(User $user, AccWarehouse $record): bool
    {
        return $this->sorWrite($user, AccWarehouse::class, 'delete');
    }

    public function bulkDelete(User $user, ?AccWarehouse $record = null): bool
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
