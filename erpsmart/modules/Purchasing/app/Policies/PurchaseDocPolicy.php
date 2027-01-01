<?php

namespace Modules\Purchasing\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Purchasing\Models\PurchaseDoc;
use Modules\Users\Models\User;

class PurchaseDocPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, PurchaseDoc $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, PurchaseDoc::class, 'create');
    }

    public function update(User $user, PurchaseDoc $record): bool
    {
        return $this->sorWrite($user, PurchaseDoc::class, 'update');
    }

    public function delete(User $user, PurchaseDoc $record): bool
    {
        return $this->sorWrite($user, PurchaseDoc::class, 'delete');
    }

    public function bulkDelete(User $user, ?PurchaseDoc $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('purchasing.view');
    }
}
