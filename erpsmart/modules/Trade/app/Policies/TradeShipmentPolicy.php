<?php

namespace Modules\Trade\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Trade\Models\TradeShipment;
use Modules\Users\Models\User;

class TradeShipmentPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, TradeShipment $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, TradeShipment $record): bool
    {
        return false;
    }

    public function delete(User $user, TradeShipment $record): bool
    {
        return false;
    }

    public function bulkDelete(User $user, ?TradeShipment $record = null): bool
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
