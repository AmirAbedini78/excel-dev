<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\ProductionBomLine;
use Modules\Users\Models\User;

class ProductionBomLinePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ProductionBomLine $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ProductionBomLine::class, 'create');
    }

    public function update(User $user, ProductionBomLine $record): bool
    {
        return $this->sorWrite($user, ProductionBomLine::class, 'update');
    }

    public function delete(User $user, ProductionBomLine $record): bool
    {
        return $this->sorWrite($user, ProductionBomLine::class, 'delete');
    }

    public function bulkDelete(User $user, ?ProductionBomLine $record = null): bool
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
