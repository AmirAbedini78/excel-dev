<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\SuiteAssets;

class SuiteAssetsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, SuiteAssets $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, SuiteAssets::class, 'create');
    }

    public function update(User $user, SuiteAssets $record): bool
    {
        return $this->sorWrite($user, SuiteAssets::class, 'update');
    }

    public function delete(User $user, SuiteAssets $record): bool
    {
        return $this->sorWrite($user, SuiteAssets::class, 'delete');
    }

    public function bulkDelete(User $user, ?SuiteAssets $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('assets.view');
    }
}
