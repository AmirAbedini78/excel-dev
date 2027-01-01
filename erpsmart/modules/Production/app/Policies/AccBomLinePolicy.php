<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\AccBomLine;
use Modules\Users\Models\User;

class AccBomLinePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, AccBomLine $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, AccBomLine::class, 'create');
    }

    public function update(User $user, AccBomLine $record): bool
    {
        return $this->sorWrite($user, AccBomLine::class, 'update');
    }

    public function delete(User $user, AccBomLine $record): bool
    {
        return $this->sorWrite($user, AccBomLine::class, 'delete');
    }

    public function bulkDelete(User $user, ?AccBomLine $record = null): bool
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
