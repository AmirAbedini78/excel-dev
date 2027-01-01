<?php

namespace Modules\Trade\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Trade\Models\TradeMilestone;
use Modules\Users\Models\User;

class TradeMilestonePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, TradeMilestone $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, TradeMilestone::class, 'create');
    }

    public function update(User $user, TradeMilestone $record): bool
    {
        return $this->sorWrite($user, TradeMilestone::class, 'update');
    }

    public function delete(User $user, TradeMilestone $record): bool
    {
        return $this->sorWrite($user, TradeMilestone::class, 'delete');
    }

    public function bulkDelete(User $user, ?TradeMilestone $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('trade.view');
    }
}
