<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtPositions;

class ExtPositionsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtPositions $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtPositions::class, 'create');
    }

    public function update(User $user, ExtPositions $record): bool
    {
        return $this->sorWrite($user, ExtPositions::class, 'update');
    }

    public function delete(User $user, ExtPositions $record): bool
    {
        return $this->sorWrite($user, ExtPositions::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtPositions $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.people.view');
    }
}
