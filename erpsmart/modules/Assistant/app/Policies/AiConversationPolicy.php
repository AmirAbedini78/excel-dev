<?php

namespace Modules\Assistant\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Assistant\Models\AiConversation;
use Modules\Users\Models\User;

class AiConversationPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, AiConversation $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, AiConversation::class, 'create');
    }

    public function update(User $user, AiConversation $record): bool
    {
        return $this->sorWrite($user, AiConversation::class, 'update');
    }

    public function delete(User $user, AiConversation $record): bool
    {
        return $this->sorWrite($user, AiConversation::class, 'delete');
    }

    public function bulkDelete(User $user, ?AiConversation $record = null): bool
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
