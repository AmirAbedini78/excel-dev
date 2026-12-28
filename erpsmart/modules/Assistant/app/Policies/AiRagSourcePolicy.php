<?php

namespace Modules\Assistant\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Assistant\Models\AiRagSource;
use Modules\Users\Models\User;

class AiRagSourcePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, AiRagSource $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, AiRagSource::class, 'create');
    }

    public function update(User $user, AiRagSource $record): bool
    {
        return $this->sorWrite($user, AiRagSource::class, 'update');
    }

    public function delete(User $user, AiRagSource $record): bool
    {
        return $this->sorWrite($user, AiRagSource::class, 'delete');
    }

    public function bulkDelete(User $user, ?AiRagSource $record = null): bool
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
