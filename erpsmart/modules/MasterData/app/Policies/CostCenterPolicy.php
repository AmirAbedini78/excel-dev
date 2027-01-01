<?php

namespace Modules\MasterData\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\MasterData\Models\CostCenter;
use Modules\Users\Models\User;

class CostCenterPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, CostCenter $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, CostCenter::class, 'create');
    }

    public function update(User $user, CostCenter $record): bool
    {
        return $this->sorWrite($user, CostCenter::class, 'update');
    }

    public function delete(User $user, CostCenter $record): bool
    {
        return $this->sorWrite($user, CostCenter::class, 'delete');
    }

    public function bulkDelete(User $user, ?CostCenter $record = null): bool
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
