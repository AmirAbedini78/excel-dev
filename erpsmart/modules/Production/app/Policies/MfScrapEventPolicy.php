<?php

namespace Modules\Production\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Production\Models\MfScrapEvent;
use Modules\Users\Models\User;

class MfScrapEventPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, MfScrapEvent $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, MfScrapEvent::class, 'create');
    }

    public function update(User $user, MfScrapEvent $record): bool
    {
        return $this->sorWrite($user, MfScrapEvent::class, 'update');
    }

    public function delete(User $user, MfScrapEvent $record): bool
    {
        return $this->sorWrite($user, MfScrapEvent::class, 'delete');
    }

    public function bulkDelete(User $user, ?MfScrapEvent $record = null): bool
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
