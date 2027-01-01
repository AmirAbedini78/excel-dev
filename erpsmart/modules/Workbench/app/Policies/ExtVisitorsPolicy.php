<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtVisitors;

class ExtVisitorsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtVisitors $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtVisitors::class, 'create');
    }

    public function update(User $user, ExtVisitors $record): bool
    {
        return $this->sorWrite($user, ExtVisitors::class, 'update');
    }

    public function delete(User $user, ExtVisitors $record): bool
    {
        return $this->sorWrite($user, ExtVisitors::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtVisitors $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.governance.view');
    }
}
