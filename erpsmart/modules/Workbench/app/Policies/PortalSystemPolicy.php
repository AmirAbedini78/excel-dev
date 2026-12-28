<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\PortalSystem;

class PortalSystemPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, PortalSystem $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, PortalSystem::class, 'create');
    }

    public function update(User $user, PortalSystem $record): bool
    {
        return $this->sorWrite($user, PortalSystem::class, 'update');
    }

    public function delete(User $user, PortalSystem $record): bool
    {
        return $this->sorWrite($user, PortalSystem::class, 'delete');
    }

    public function bulkDelete(User $user, ?PortalSystem $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('systems.view');
    }
}
