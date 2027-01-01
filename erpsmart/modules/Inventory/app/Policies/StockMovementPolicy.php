<?php

namespace Modules\Inventory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Inventory\Models\StockMovement;
use Modules\Users\Models\User;

class StockMovementPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, StockMovement $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, StockMovement::class, 'create');
    }

    public function update(User $user, StockMovement $record): bool
    {
        return $this->sorWrite($user, StockMovement::class, 'update');
    }

    public function delete(User $user, StockMovement $record): bool
    {
        return $this->sorWrite($user, StockMovement::class, 'delete');
    }

    public function bulkDelete(User $user, ?StockMovement $record = null): bool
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
