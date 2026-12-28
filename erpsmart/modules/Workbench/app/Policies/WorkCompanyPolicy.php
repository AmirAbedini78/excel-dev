<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\WorkCompany;

class WorkCompanyPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, WorkCompany $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, WorkCompany::class, 'create');
    }

    public function update(User $user, WorkCompany $record): bool
    {
        return $this->sorWrite($user, WorkCompany::class, 'update');
    }

    public function delete(User $user, WorkCompany $record): bool
    {
        return $this->sorWrite($user, WorkCompany::class, 'delete');
    }

    public function bulkDelete(User $user, ?WorkCompany $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('companies.view');
    }
}
