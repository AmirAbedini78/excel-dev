<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtServiceContracts;

class ExtServiceContractsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtServiceContracts $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtServiceContracts::class, 'create');
    }

    public function update(User $user, ExtServiceContracts $record): bool
    {
        return $this->sorWrite($user, ExtServiceContracts::class, 'update');
    }

    public function delete(User $user, ExtServiceContracts $record): bool
    {
        return $this->sorWrite($user, ExtServiceContracts::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtServiceContracts $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.service.view');
    }
}
