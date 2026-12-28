<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\MfQcEvent;
use Modules\Users\Models\User;

class MfQcEventPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, MfQcEvent $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, MfQcEvent::class, 'create');
    }

    public function update(User $user, MfQcEvent $record): bool
    {
        return $this->sorWrite($user, MfQcEvent::class, 'update');
    }

    public function delete(User $user, MfQcEvent $record): bool
    {
        return $this->sorWrite($user, MfQcEvent::class, 'delete');
    }

    public function bulkDelete(User $user, ?MfQcEvent $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('production.view');
    }
}
