<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtVendorOffers;

class ExtVendorOffersPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtVendorOffers $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtVendorOffers::class, 'create');
    }

    public function update(User $user, ExtVendorOffers $record): bool
    {
        return $this->sorWrite($user, ExtVendorOffers::class, 'update');
    }

    public function delete(User $user, ExtVendorOffers $record): bool
    {
        return $this->sorWrite($user, ExtVendorOffers::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtVendorOffers $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.commerce.view');
    }
}
