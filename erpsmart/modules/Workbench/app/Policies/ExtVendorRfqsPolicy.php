<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtVendorRfqs;

class ExtVendorRfqsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtVendorRfqs $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtVendorRfqs::class, 'create');
    }

    public function update(User $user, ExtVendorRfqs $record): bool
    {
        return $this->sorWrite($user, ExtVendorRfqs::class, 'update');
    }

    public function delete(User $user, ExtVendorRfqs $record): bool
    {
        return $this->sorWrite($user, ExtVendorRfqs::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtVendorRfqs $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.commerce.view');
    }
}
