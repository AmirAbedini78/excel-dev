<?php

namespace Modules\Sales\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Sales\Models\SalesLine;
use Modules\Users\Models\User;

class SalesLinePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, SalesLine $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, SalesLine::class, 'create');
    }

    public function update(User $user, SalesLine $record): bool
    {
        return $this->sorWrite($user, SalesLine::class, 'update');
    }

    public function delete(User $user, SalesLine $record): bool
    {
        return $this->sorWrite($user, SalesLine::class, 'delete');
    }

    public function bulkDelete(User $user, ?SalesLine $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('sales.view');
    }
}
