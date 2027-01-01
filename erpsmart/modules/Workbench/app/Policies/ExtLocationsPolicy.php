<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtLocations;

class ExtLocationsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtLocations $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtLocations::class, 'create');
    }

    public function update(User $user, ExtLocations $record): bool
    {
        return $this->sorWrite($user, ExtLocations::class, 'update');
    }

    public function delete(User $user, ExtLocations $record): bool
    {
        return $this->sorWrite($user, ExtLocations::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtLocations $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.warehouse.view');
    }
}
