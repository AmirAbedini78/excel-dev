<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtContracts;

class ExtContractsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtContracts $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtContracts::class, 'create');
    }

    public function update(User $user, ExtContracts $record): bool
    {
        return $this->sorWrite($user, ExtContracts::class, 'update');
    }

    public function delete(User $user, ExtContracts $record): bool
    {
        return $this->sorWrite($user, ExtContracts::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtContracts $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.people.view');
    }
}
