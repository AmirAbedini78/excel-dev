<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtEventAttendees;

class ExtEventAttendeesPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtEventAttendees $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtEventAttendees::class, 'create');
    }

    public function update(User $user, ExtEventAttendees $record): bool
    {
        return $this->sorWrite($user, ExtEventAttendees::class, 'update');
    }

    public function delete(User $user, ExtEventAttendees $record): bool
    {
        return $this->sorWrite($user, ExtEventAttendees::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtEventAttendees $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.growth.view');
    }
}
