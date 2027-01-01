<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\MfOrderBomSnapshot;
use Modules\Users\Models\User;

class MfOrderBomSnapshotPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, MfOrderBomSnapshot $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, MfOrderBomSnapshot::class, 'create');
    }

    public function update(User $user, MfOrderBomSnapshot $record): bool
    {
        return $this->sorWrite($user, MfOrderBomSnapshot::class, 'update');
    }

    public function delete(User $user, MfOrderBomSnapshot $record): bool
    {
        return $this->sorWrite($user, MfOrderBomSnapshot::class, 'delete');
    }

    public function bulkDelete(User $user, ?MfOrderBomSnapshot $record = null): bool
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
