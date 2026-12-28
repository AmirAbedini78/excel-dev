<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\AccProductionOrder;
use Modules\Users\Models\User;

class AccProductionOrderPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, AccProductionOrder $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, AccProductionOrder::class, 'create');
    }

    public function update(User $user, AccProductionOrder $record): bool
    {
        return $this->sorWrite($user, AccProductionOrder::class, 'update');
    }

    public function delete(User $user, AccProductionOrder $record): bool
    {
        return $this->sorWrite($user, AccProductionOrder::class, 'delete');
    }

    public function bulkDelete(User $user, ?AccProductionOrder $record = null): bool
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
