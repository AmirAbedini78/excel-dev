<?php

namespace Modules\Accounting\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Accounting\Models\FixedAsset;
use Modules\Users\Models\User;

class FixedAssetPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, FixedAsset $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, FixedAsset::class, 'create');
    }

    public function update(User $user, FixedAsset $record): bool
    {
        return $this->sorWrite($user, FixedAsset::class, 'update');
    }

    public function delete(User $user, FixedAsset $record): bool
    {
        return $this->sorWrite($user, FixedAsset::class, 'delete');
    }

    public function bulkDelete(User $user, ?FixedAsset $record = null): bool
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
