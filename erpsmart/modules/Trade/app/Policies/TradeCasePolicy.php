<?php

namespace Modules\Trade\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Trade\Models\TradeCase;
use Modules\Users\Models\User;

class TradeCasePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, TradeCase $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, TradeCase::class, 'create');
    }

    public function update(User $user, TradeCase $record): bool
    {
        return $this->sorWrite($user, TradeCase::class, 'update');
    }

    public function delete(User $user, TradeCase $record): bool
    {
        return $this->sorWrite($user, TradeCase::class, 'delete');
    }

    public function bulkDelete(User $user, ?TradeCase $record = null): bool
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
