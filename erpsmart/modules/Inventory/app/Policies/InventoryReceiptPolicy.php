<?php

namespace Modules\Inventory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Inventory\Models\InventoryReceipt;
use Modules\Users\Models\User;

class InventoryReceiptPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, InventoryReceipt $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, InventoryReceipt::class, 'create');
    }

    public function update(User $user, InventoryReceipt $record): bool
    {
        return $this->sorWrite($user, InventoryReceipt::class, 'update');
    }

    public function delete(User $user, InventoryReceipt $record): bool
    {
        return $this->sorWrite($user, InventoryReceipt::class, 'delete');
    }

    public function bulkDelete(User $user, ?InventoryReceipt $record = null): bool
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
