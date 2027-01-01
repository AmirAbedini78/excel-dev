<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtShifts;

class ExtShiftsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtShifts $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtShifts::class, 'create');
    }

    public function update(User $user, ExtShifts $record): bool
    {
        return $this->sorWrite($user, ExtShifts::class, 'update');
    }

    public function delete(User $user, ExtShifts $record): bool
    {
        return $this->sorWrite($user, ExtShifts::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtShifts $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.people.view');
    }
}
