<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\MonthlyPlan;

class MonthlyPlanPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, MonthlyPlan $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, MonthlyPlan::class, 'create');
    }

    public function update(User $user, MonthlyPlan $record): bool
    {
        return $this->sorWrite($user, MonthlyPlan::class, 'update');
    }

    public function delete(User $user, MonthlyPlan $record): bool
    {
        return $this->sorWrite($user, MonthlyPlan::class, 'delete');
    }

    public function bulkDelete(User $user, ?MonthlyPlan $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('monthly.view');
    }
}
