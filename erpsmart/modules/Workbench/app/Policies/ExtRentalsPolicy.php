<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtRentals;

class ExtRentalsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtRentals $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtRentals::class, 'create');
    }

    public function update(User $user, ExtRentals $record): bool
    {
        return $this->sorWrite($user, ExtRentals::class, 'update');
    }

    public function delete(User $user, ExtRentals $record): bool
    {
        return $this->sorWrite($user, ExtRentals::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtRentals $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.commerce.view');
    }
}
