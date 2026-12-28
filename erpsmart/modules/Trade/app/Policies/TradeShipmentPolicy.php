<?php

namespace Modules\Trade\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Trade\Models\TradeShipment;
use Modules\Users\Models\User;

class TradeShipmentPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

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
        return $this->sorWrite($user, TradeShipment::class, 'create');
    }

    public function update(User $user, TradeShipment $record): bool
    {
        return $this->sorWrite($user, TradeShipment::class, 'update');
    }

    public function delete(User $user, TradeShipment $record): bool
    {
        return $this->sorWrite($user, TradeShipment::class, 'delete');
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
