<?php

namespace Modules\Sales\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Sales\Models\ArReceipt;
use Modules\Users\Models\User;

class ArReceiptPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ArReceipt $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ArReceipt::class, 'create');
    }

    public function update(User $user, ArReceipt $record): bool
    {
        return $this->sorWrite($user, ArReceipt::class, 'update');
    }

    public function delete(User $user, ArReceipt $record): bool
    {
        return $this->sorWrite($user, ArReceipt::class, 'delete');
    }

    public function bulkDelete(User $user, ?ArReceipt $record = null): bool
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
