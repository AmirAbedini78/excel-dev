<?php

namespace Modules\Accounting\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Accounting\Models\PeriodClose;
use Modules\Users\Models\User;

class PeriodClosePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, PeriodClose $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, PeriodClose $record): bool
    {
        return false;
    }

    public function delete(User $user, PeriodClose $record): bool
    {
        return false;
    }

    public function bulkDelete(User $user, ?PeriodClose $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('accounting.view');
    }
}
