<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtPriceLists;

class ExtPriceListsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtPriceLists $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtPriceLists::class, 'create');
    }

    public function update(User $user, ExtPriceLists $record): bool
    {
        return $this->sorWrite($user, ExtPriceLists::class, 'update');
    }

    public function delete(User $user, ExtPriceLists $record): bool
    {
        return $this->sorWrite($user, ExtPriceLists::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtPriceLists $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.commerce.view');
    }
}
