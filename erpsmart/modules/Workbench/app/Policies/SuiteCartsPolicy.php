<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\SuiteCarts;

class SuiteCartsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, SuiteCarts $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, SuiteCarts::class, 'create');
    }

    public function update(User $user, SuiteCarts $record): bool
    {
        return $this->sorWrite($user, SuiteCarts::class, 'update');
    }

    public function delete(User $user, SuiteCarts $record): bool
    {
        return $this->sorWrite($user, SuiteCarts::class, 'delete');
    }

    public function bulkDelete(User $user, ?SuiteCarts $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('pos.view');
    }
}
