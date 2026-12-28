<?php

namespace Modules\Workflow\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Workflow\Models\WorkflowDefinition;
use Modules\Users\Models\User;

class WorkflowDefinitionPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, WorkflowDefinition $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, WorkflowDefinition::class, 'create');
    }

    public function update(User $user, WorkflowDefinition $record): bool
    {
        return $this->sorWrite($user, WorkflowDefinition::class, 'update');
    }

    public function delete(User $user, WorkflowDefinition $record): bool
    {
        return $this->sorWrite($user, WorkflowDefinition::class, 'delete');
    }

    public function bulkDelete(User $user, ?WorkflowDefinition $record = null): bool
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
