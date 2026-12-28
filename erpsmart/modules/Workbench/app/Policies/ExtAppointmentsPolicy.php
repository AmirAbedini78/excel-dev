<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtAppointments;

class ExtAppointmentsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtAppointments $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtAppointments::class, 'create');
    }

    public function update(User $user, ExtAppointments $record): bool
    {
        return $this->sorWrite($user, ExtAppointments::class, 'update');
    }

    public function delete(User $user, ExtAppointments $record): bool
    {
        return $this->sorWrite($user, ExtAppointments::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtAppointments $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.service.view');
    }
}
