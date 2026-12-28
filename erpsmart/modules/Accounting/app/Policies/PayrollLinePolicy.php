<?php

namespace Modules\Accounting\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Accounting\Models\PayrollLine;
use Modules\Users\Models\User;

class PayrollLinePolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, PayrollLine $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, PayrollLine::class, 'create');
    }

    public function update(User $user, PayrollLine $record): bool
    {
        return $this->sorWrite($user, PayrollLine::class, 'update');
    }

    public function delete(User $user, PayrollLine $record): bool
    {
        return $this->sorWrite($user, PayrollLine::class, 'delete');
    }

    public function bulkDelete(User $user, ?PayrollLine $record = null): bool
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
