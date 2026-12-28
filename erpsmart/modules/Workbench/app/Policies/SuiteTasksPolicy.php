<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\SuiteTasks;

class SuiteTasksPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, SuiteTasks $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, SuiteTasks::class, 'create');
    }

    public function update(User $user, SuiteTasks $record): bool
    {
        return $this->sorWrite($user, SuiteTasks::class, 'update');
    }

    public function delete(User $user, SuiteTasks $record): bool
    {
        return $this->sorWrite($user, SuiteTasks::class, 'delete');
    }

    public function bulkDelete(User $user, ?SuiteTasks $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('projects.view');
    }
}
