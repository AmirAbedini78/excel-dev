<?php

namespace Modules\Workflow\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Workflow\Models\WorkflowEvent;
use Modules\Users\Models\User;

class WorkflowEventPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, WorkflowEvent $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, WorkflowEvent::class, 'create');
    }

    public function update(User $user, WorkflowEvent $record): bool
    {
        return $this->sorWrite($user, WorkflowEvent::class, 'update');
    }

    public function delete(User $user, WorkflowEvent $record): bool
    {
        return $this->sorWrite($user, WorkflowEvent::class, 'delete');
    }

    public function bulkDelete(User $user, ?WorkflowEvent $record = null): bool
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
