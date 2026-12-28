<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\ProductionBom;
use Modules\Users\Models\User;

class ProductionBomPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ProductionBom $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ProductionBom::class, 'create');
    }

    public function update(User $user, ProductionBom $record): bool
    {
        return $this->sorWrite($user, ProductionBom::class, 'update');
    }

    public function delete(User $user, ProductionBom $record): bool
    {
        return $this->sorWrite($user, ProductionBom::class, 'delete');
    }

    public function bulkDelete(User $user, ?ProductionBom $record = null): bool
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
