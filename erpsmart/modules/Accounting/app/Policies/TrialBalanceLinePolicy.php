<?php

namespace Modules\Accounting\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Accounting\Models\TrialBalanceLine;
use Modules\Users\Models\User;

class TrialBalanceLinePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, TrialBalanceLine $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, TrialBalanceLine::class, 'create');
    }

    public function update(User $user, TrialBalanceLine $record): bool
    {
        return $this->sorWrite($user, TrialBalanceLine::class, 'update');
    }

    public function delete(User $user, TrialBalanceLine $record): bool
    {
        return $this->sorWrite($user, TrialBalanceLine::class, 'delete');
    }

    public function bulkDelete(User $user, ?TrialBalanceLine $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('accounting.reports.view');
    }
}
