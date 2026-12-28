<?php

namespace Modules\Accounting\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Accounting\Models\VoucherLine;
use Modules\Users\Models\User;

class VoucherLinePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, VoucherLine $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, VoucherLine::class, 'create');
    }

    public function update(User $user, VoucherLine $record): bool
    {
        return $this->sorWrite($user, VoucherLine::class, 'update');
    }

    public function delete(User $user, VoucherLine $record): bool
    {
        return $this->sorWrite($user, VoucherLine::class, 'delete');
    }

    public function bulkDelete(User $user, ?VoucherLine $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('accounting.reports.view');
    }
}
