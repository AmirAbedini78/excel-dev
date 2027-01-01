<?php

namespace Modules\Accounting\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Accounting\Models\Employee;
use Modules\Users\Models\User;

class EmployeePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, Employee $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, Employee::class, 'create');
    }

    public function update(User $user, Employee $record): bool
    {
        return $this->sorWrite($user, Employee::class, 'update');
    }

    public function delete(User $user, Employee $record): bool
    {
        return $this->sorWrite($user, Employee::class, 'delete');
    }

    public function bulkDelete(User $user, ?Employee $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('accounting.view');
    }
}
