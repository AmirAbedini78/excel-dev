<?php

namespace Modules\Treasury\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Treasury\Models\CashTransaction;
use Modules\Users\Models\User;

class CashTransactionPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, CashTransaction $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, CashTransaction::class, 'create');
    }

    public function update(User $user, CashTransaction $record): bool
    {
        return $this->sorWrite($user, CashTransaction::class, 'update');
    }

    public function delete(User $user, CashTransaction $record): bool
    {
        return $this->sorWrite($user, CashTransaction::class, 'delete');
    }

    public function bulkDelete(User $user, ?CashTransaction $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('accounting.view');
    }
}
