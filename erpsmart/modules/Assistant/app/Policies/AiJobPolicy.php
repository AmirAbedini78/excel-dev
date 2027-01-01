<?php

namespace Modules\Assistant\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Assistant\Models\AiJob;
use Modules\Users\Models\User;

class AiJobPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, AiJob $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, AiJob::class, 'create');
    }

    public function update(User $user, AiJob $record): bool
    {
        return $this->sorWrite($user, AiJob::class, 'update');
    }

    public function delete(User $user, AiJob $record): bool
    {
        return $this->sorWrite($user, AiJob::class, 'delete');
    }

    public function bulkDelete(User $user, ?AiJob $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('ai.use');
    }
}
