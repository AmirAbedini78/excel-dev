<?php

namespace Modules\Trade\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Trade\Models\TradeCost;
use Modules\Users\Models\User;

class TradeCostPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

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
        return $this->sorWrite($user, TradeCost::class, 'create');
    }

    public function update(User $user, TradeCost $record): bool
    {
        return $this->sorWrite($user, TradeCost::class, 'update');
    }

    public function delete(User $user, TradeCost $record): bool
    {
        return $this->sorWrite($user, TradeCost::class, 'delete');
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
