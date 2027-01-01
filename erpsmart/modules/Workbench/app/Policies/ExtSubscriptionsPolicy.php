<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtSubscriptions;

class ExtSubscriptionsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtSubscriptions $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtSubscriptions::class, 'create');
    }

    public function update(User $user, ExtSubscriptions $record): bool
    {
        return $this->sorWrite($user, ExtSubscriptions::class, 'update');
    }

    public function delete(User $user, ExtSubscriptions $record): bool
    {
        return $this->sorWrite($user, ExtSubscriptions::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtSubscriptions $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.commerce.view');
    }
}
