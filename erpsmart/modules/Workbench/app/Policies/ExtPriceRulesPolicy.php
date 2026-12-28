<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtPriceRules;

class ExtPriceRulesPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtPriceRules $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtPriceRules::class, 'create');
    }

    public function update(User $user, ExtPriceRules $record): bool
    {
        return $this->sorWrite($user, ExtPriceRules::class, 'update');
    }

    public function delete(User $user, ExtPriceRules $record): bool
    {
        return $this->sorWrite($user, ExtPriceRules::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtPriceRules $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.commerce.view');
    }
}
