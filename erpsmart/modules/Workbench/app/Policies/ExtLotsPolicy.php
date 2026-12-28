<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtLots;

class ExtLotsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtLots $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtLots::class, 'create');
    }

    public function update(User $user, ExtLots $record): bool
    {
        return $this->sorWrite($user, ExtLots::class, 'update');
    }

    public function delete(User $user, ExtLots $record): bool
    {
        return $this->sorWrite($user, ExtLots::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtLots $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.warehouse.view');
    }
}
