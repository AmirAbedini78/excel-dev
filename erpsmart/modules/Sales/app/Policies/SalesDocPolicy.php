<?php

namespace Modules\Sales\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Sales\Models\SalesDoc;
use Modules\Users\Models\User;

class SalesDocPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, SalesDoc $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, SalesDoc::class, 'create');
    }

    public function update(User $user, SalesDoc $record): bool
    {
        return $this->sorWrite($user, SalesDoc::class, 'update');
    }

    public function delete(User $user, SalesDoc $record): bool
    {
        return $this->sorWrite($user, SalesDoc::class, 'delete');
    }

    public function bulkDelete(User $user, ?SalesDoc $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('sales.view');
    }
}
