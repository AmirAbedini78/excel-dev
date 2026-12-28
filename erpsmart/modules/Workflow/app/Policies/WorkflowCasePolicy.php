<?php

namespace Modules\Workflow\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Workflow\Models\WorkflowCase;
use Modules\Users\Models\User;

class WorkflowCasePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, WorkflowCase $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, WorkflowCase::class, 'create');
    }

    public function update(User $user, WorkflowCase $record): bool
    {
        return $this->sorWrite($user, WorkflowCase::class, 'update');
    }

    public function delete(User $user, WorkflowCase $record): bool
    {
        return $this->sorWrite($user, WorkflowCase::class, 'delete');
    }

    public function bulkDelete(User $user, ?WorkflowCase $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('workflow.view');
    }
}
