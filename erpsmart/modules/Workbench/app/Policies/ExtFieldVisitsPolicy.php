<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtFieldVisits;

class ExtFieldVisitsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtFieldVisits $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtFieldVisits::class, 'create');
    }

    public function update(User $user, ExtFieldVisits $record): bool
    {
        return $this->sorWrite($user, ExtFieldVisits::class, 'update');
    }

    public function delete(User $user, ExtFieldVisits $record): bool
    {
        return $this->sorWrite($user, ExtFieldVisits::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtFieldVisits $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.service.view');
    }
}
