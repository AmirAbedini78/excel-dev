<?php

namespace Modules\MasterData\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\MasterData\Models\Item;
use Modules\Users\Models\User;

class ItemPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, Item $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, Item::class, 'create');
    }

    public function update(User $user, Item $record): bool
    {
        return $this->sorWrite($user, Item::class, 'update');
    }

    public function delete(User $user, Item $record): bool
    {
        return $this->sorWrite($user, Item::class, 'delete');
    }

    public function bulkDelete(User $user, ?Item $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('accounting.master.view');
    }
}
