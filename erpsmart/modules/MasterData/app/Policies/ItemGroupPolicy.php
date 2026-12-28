<?php

namespace Modules\MasterData\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\MasterData\Models\ItemGroup;
use Modules\Users\Models\User;

class ItemGroupPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ItemGroup $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ItemGroup::class, 'create');
    }

    public function update(User $user, ItemGroup $record): bool
    {
        return $this->sorWrite($user, ItemGroup::class, 'update');
    }

    public function delete(User $user, ItemGroup $record): bool
    {
        return $this->sorWrite($user, ItemGroup::class, 'delete');
    }

    public function bulkDelete(User $user, ?ItemGroup $record = null): bool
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
