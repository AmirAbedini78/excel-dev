<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtEngineeringChanges;

class ExtEngineeringChangesPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtEngineeringChanges $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtEngineeringChanges::class, 'create');
    }

    public function update(User $user, ExtEngineeringChanges $record): bool
    {
        return $this->sorWrite($user, ExtEngineeringChanges::class, 'update');
    }

    public function delete(User $user, ExtEngineeringChanges $record): bool
    {
        return $this->sorWrite($user, ExtEngineeringChanges::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtEngineeringChanges $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.factory.view');
    }
}
