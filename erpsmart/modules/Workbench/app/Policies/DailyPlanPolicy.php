<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\DailyPlan;

class DailyPlanPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, DailyPlan $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, DailyPlan::class, 'create');
    }

    public function update(User $user, DailyPlan $record): bool
    {
        return $this->sorWrite($user, DailyPlan::class, 'update');
    }

    public function delete(User $user, DailyPlan $record): bool
    {
        return $this->sorWrite($user, DailyPlan::class, 'delete');
    }

    public function bulkDelete(User $user, ?DailyPlan $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('daily.view');
    }
}
