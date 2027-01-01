<?php

namespace Modules\MasterData\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\MasterData\Models\FiscalYear;
use Modules\Users\Models\User;

class FiscalYearPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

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
        return $this->sorWrite($user, FiscalYear::class, 'create');
    }

    public function update(User $user, FiscalYear $record): bool
    {
        return $this->sorWrite($user, FiscalYear::class, 'update');
    }

    public function delete(User $user, FiscalYear $record): bool
    {
        return $this->sorWrite($user, FiscalYear::class, 'delete');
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
