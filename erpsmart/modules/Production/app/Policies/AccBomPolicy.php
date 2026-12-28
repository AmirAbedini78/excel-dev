<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\AccBom;
use Modules\Users\Models\User;

class AccBomPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, AccBom $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, AccBom::class, 'create');
    }

    public function update(User $user, AccBom $record): bool
    {
        return $this->sorWrite($user, AccBom::class, 'update');
    }

    public function delete(User $user, AccBom $record): bool
    {
        return $this->sorWrite($user, AccBom::class, 'delete');
    }

    public function bulkDelete(User $user, ?AccBom $record = null): bool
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
