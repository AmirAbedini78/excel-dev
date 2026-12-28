<?php

namespace Modules\Inventory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Inventory\Models\InventoryDoc;
use Modules\Users\Models\User;

class InventoryDocPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, InventoryDoc $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, InventoryDoc::class, 'create');
    }

    public function update(User $user, InventoryDoc $record): bool
    {
        return $this->sorWrite($user, InventoryDoc::class, 'update');
    }

    public function delete(User $user, InventoryDoc $record): bool
    {
        return $this->sorWrite($user, InventoryDoc::class, 'delete');
    }

    public function bulkDelete(User $user, ?InventoryDoc $record = null): bool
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
