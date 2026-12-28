<?php

namespace Modules\Trade\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Trade\Models\TradeCost;
use Modules\Users\Models\User;

class TradeCostPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, TradeCost $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, TradeCost $record): bool
    {
        return false;
    }

    public function delete(User $user, TradeCost $record): bool
    {
        return false;
    }

    public function bulkDelete(User $user, ?TradeCost $record = null): bool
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
