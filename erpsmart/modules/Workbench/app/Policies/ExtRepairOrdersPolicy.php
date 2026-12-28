<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtRepairOrders;

class ExtRepairOrdersPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtRepairOrders $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtRepairOrders::class, 'create');
    }

    public function update(User $user, ExtRepairOrders $record): bool
    {
        return $this->sorWrite($user, ExtRepairOrders::class, 'update');
    }

    public function delete(User $user, ExtRepairOrders $record): bool
    {
        return $this->sorWrite($user, ExtRepairOrders::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtRepairOrders $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.service.view');
    }
}
