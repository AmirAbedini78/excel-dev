<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\MfQcEvent;
use Modules\Users\Models\User;

class MfQcEventPolicy
{
    use HandlesAuthorization;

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
        return false;
    }

    public function update(User $user, MfQcEvent $record): bool
    {
        return false;
    }

    public function delete(User $user, MfQcEvent $record): bool
    {
        return false;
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
