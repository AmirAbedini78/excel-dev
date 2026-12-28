<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtFleet;

class ExtFleetPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtFleet $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtFleet::class, 'create');
    }

    public function update(User $user, ExtFleet $record): bool
    {
        return $this->sorWrite($user, ExtFleet::class, 'update');
    }

    public function delete(User $user, ExtFleet $record): bool
    {
        return $this->sorWrite($user, ExtFleet::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtFleet $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.governance.view');
    }
}
