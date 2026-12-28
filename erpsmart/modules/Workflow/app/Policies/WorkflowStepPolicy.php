<?php

namespace Modules\Workflow\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Workflow\Models\WorkflowStep;
use Modules\Users\Models\User;

class WorkflowStepPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, WorkflowStep $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, WorkflowStep $record): bool
    {
        return false;
    }

    public function delete(User $user, WorkflowStep $record): bool
    {
        return false;
    }

    public function bulkDelete(User $user, ?WorkflowStep $record = null): bool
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
