<?php

namespace Modules\Accounting\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Accounting\Models\PayrollRun;
use Modules\Users\Models\User;

class PayrollRunPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, PayrollRun $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, PayrollRun::class, 'create');
    }

    public function update(User $user, PayrollRun $record): bool
    {
        return $this->sorWrite($user, PayrollRun::class, 'update');
    }

    public function delete(User $user, PayrollRun $record): bool
    {
        return $this->sorWrite($user, PayrollRun::class, 'delete');
    }

    public function bulkDelete(User $user, ?PayrollRun $record = null): bool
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
