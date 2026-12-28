<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\MfWorkOp;
use Modules\Users\Models\User;

class MfWorkOpPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, MfWorkOp $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, MfWorkOp::class, 'create');
    }

    public function update(User $user, MfWorkOp $record): bool
    {
        return $this->sorWrite($user, MfWorkOp::class, 'update');
    }

    public function delete(User $user, MfWorkOp $record): bool
    {
        return $this->sorWrite($user, MfWorkOp::class, 'delete');
    }

    public function bulkDelete(User $user, ?MfWorkOp $record = null): bool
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
