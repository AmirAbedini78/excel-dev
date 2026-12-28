<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\ProductionPlan;
use Modules\Users\Models\User;

class ProductionPlanPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ProductionPlan $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ProductionPlan::class, 'create');
    }

    public function update(User $user, ProductionPlan $record): bool
    {
        return $this->sorWrite($user, ProductionPlan::class, 'update');
    }

    public function delete(User $user, ProductionPlan $record): bool
    {
        return $this->sorWrite($user, ProductionPlan::class, 'delete');
    }

    public function bulkDelete(User $user, ?ProductionPlan $record = null): bool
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
