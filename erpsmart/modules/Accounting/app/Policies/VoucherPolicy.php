<?php

namespace Modules\Accounting\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Accounting\Models\Voucher;
use Modules\Users\Models\User;

class VoucherPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, Voucher $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, Voucher::class, 'create');
    }

    public function update(User $user, Voucher $record): bool
    {
        return $this->sorWrite($user, Voucher::class, 'update');
    }

    public function delete(User $user, Voucher $record): bool
    {
        return $this->sorWrite($user, Voucher::class, 'delete');
    }

    public function bulkDelete(User $user, ?Voucher $record = null): bool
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
