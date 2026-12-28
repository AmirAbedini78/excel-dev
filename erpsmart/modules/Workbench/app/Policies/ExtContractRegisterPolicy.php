<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtContractRegister;

class ExtContractRegisterPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtContractRegister $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtContractRegister::class, 'create');
    }

    public function update(User $user, ExtContractRegister $record): bool
    {
        return $this->sorWrite($user, ExtContractRegister::class, 'update');
    }

    public function delete(User $user, ExtContractRegister $record): bool
    {
        return $this->sorWrite($user, ExtContractRegister::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtContractRegister $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.knowledge.view');
    }
}
