<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\SuiteLeave;

class SuiteLeavePolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, SuiteLeave $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, SuiteLeave::class, 'create');
    }

    public function update(User $user, SuiteLeave $record): bool
    {
        return $this->sorWrite($user, SuiteLeave::class, 'update');
    }

    public function delete(User $user, SuiteLeave $record): bool
    {
        return $this->sorWrite($user, SuiteLeave::class, 'delete');
    }

    public function bulkDelete(User $user, ?SuiteLeave $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('hr.view');
    }
}
