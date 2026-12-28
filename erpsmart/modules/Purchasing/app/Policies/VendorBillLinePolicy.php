<?php

namespace Modules\Purchasing\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Purchasing\Models\VendorBillLine;
use Modules\Users\Models\User;

class VendorBillLinePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, VendorBillLine $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, VendorBillLine $record): bool
    {
        return false;
    }

    public function delete(User $user, VendorBillLine $record): bool
    {
        return false;
    }

    public function bulkDelete(User $user, ?VendorBillLine $record = null): bool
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
