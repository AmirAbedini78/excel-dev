<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\MfProductionOrder;
use Modules\Users\Models\User;

class MfProductionOrderPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, MfProductionOrder $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, MfProductionOrder $record): bool
    {
        return false;
    }

    public function delete(User $user, MfProductionOrder $record): bool
    {
        return false;
    }

    public function bulkDelete(User $user, ?MfProductionOrder $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('production.view');
    }
}
