<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\SuiteEmployees;

class SuiteEmployeesPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, SuiteEmployees $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, SuiteEmployees::class, 'create');
    }

    public function update(User $user, SuiteEmployees $record): bool
    {
        return $this->sorWrite($user, SuiteEmployees::class, 'update');
    }

    public function delete(User $user, SuiteEmployees $record): bool
    {
        return $this->sorWrite($user, SuiteEmployees::class, 'delete');
    }

    public function bulkDelete(User $user, ?SuiteEmployees $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('hr.view');
    }
}
