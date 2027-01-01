<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtReorderRules;

class ExtReorderRulesPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtReorderRules $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtReorderRules::class, 'create');
    }

    public function update(User $user, ExtReorderRules $record): bool
    {
        return $this->sorWrite($user, ExtReorderRules::class, 'update');
    }

    public function delete(User $user, ExtReorderRules $record): bool
    {
        return $this->sorWrite($user, ExtReorderRules::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtReorderRules $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.warehouse.view');
    }
}
