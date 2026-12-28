<?php

namespace Modules\Accounting\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Accounting\Models\ChartAccount;
use Modules\Users\Models\User;

class ChartAccountPolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ChartAccount $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ChartAccount $record): bool
    {
        return false;
    }

    public function delete(User $user, ChartAccount $record): bool
    {
        return false;
    }

    public function bulkDelete(User $user, ?ChartAccount $record = null): bool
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
