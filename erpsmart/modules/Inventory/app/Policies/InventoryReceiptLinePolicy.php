<?php

namespace Modules\Inventory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Inventory\Models\InventoryReceiptLine;
use Modules\Users\Models\User;

class InventoryReceiptLinePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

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
        return $this->sorWrite($user, InventoryReceiptLine::class, 'create');
    }

    public function update(User $user, InventoryReceiptLine $record): bool
    {
        return $this->sorWrite($user, InventoryReceiptLine::class, 'update');
    }

    public function delete(User $user, InventoryReceiptLine $record): bool
    {
        return $this->sorWrite($user, InventoryReceiptLine::class, 'delete');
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
