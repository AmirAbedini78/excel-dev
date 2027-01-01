<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtWorkCenters;

class ExtWorkCentersPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtWorkCenters $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtWorkCenters::class, 'create');
    }

    public function update(User $user, ExtWorkCenters $record): bool
    {
        return $this->sorWrite($user, ExtWorkCenters::class, 'update');
    }

    public function delete(User $user, ExtWorkCenters $record): bool
    {
        return $this->sorWrite($user, ExtWorkCenters::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtWorkCenters $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.factory.view');
    }
}
