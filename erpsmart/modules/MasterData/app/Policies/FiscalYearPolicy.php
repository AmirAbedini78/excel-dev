<?php

namespace Modules\MasterData\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\MasterData\Models\FiscalYear;
use Modules\Users\Models\User;

class FiscalYearPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, FiscalYear $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, FiscalYear $record): bool
    {
        return false;
    }

    public function delete(User $user, FiscalYear $record): bool
    {
        return false;
    }

    public function bulkDelete(User $user, ?FiscalYear $record = null): bool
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
