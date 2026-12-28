<?php

namespace Modules\MasterData\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\MasterData\Models\CompanyProfile;
use Modules\Users\Models\User;

class CompanyProfilePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, CompanyProfile $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, CompanyProfile::class, 'create');
    }

    public function update(User $user, CompanyProfile $record): bool
    {
        return $this->sorWrite($user, CompanyProfile::class, 'update');
    }

    public function delete(User $user, CompanyProfile $record): bool
    {
        return $this->sorWrite($user, CompanyProfile::class, 'delete');
    }

    public function bulkDelete(User $user, ?CompanyProfile $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('accounting.master.view');
    }
}
