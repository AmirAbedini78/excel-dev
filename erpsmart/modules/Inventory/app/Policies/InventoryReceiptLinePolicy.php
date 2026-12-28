<?php

namespace Modules\Inventory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Inventory\Models\InventoryReceiptLine;
use Modules\Users\Models\User;

class InventoryReceiptLinePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, InventoryReceiptLine $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, InventoryReceiptLine $record): bool
    {
        return false;
    }

    public function delete(User $user, InventoryReceiptLine $record): bool
    {
        return false;
    }

    public function bulkDelete(User $user, ?InventoryReceiptLine $record = null): bool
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
