<?php

namespace Modules\Accounting\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Accounting\Models\AssetEvent;
use Modules\Users\Models\User;

class AssetEventPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, AssetEvent $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AssetEvent $record): bool
    {
        return false;
    }

    public function delete(User $user, AssetEvent $record): bool
    {
        return false;
    }

    public function bulkDelete(User $user, ?AssetEvent $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('accounting.view');
    }
}
