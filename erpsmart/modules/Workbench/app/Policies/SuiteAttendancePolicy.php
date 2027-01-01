<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\SuiteAttendance;

class SuiteAttendancePolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, SuiteAttendance $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, SuiteAttendance::class, 'create');
    }

    public function update(User $user, SuiteAttendance $record): bool
    {
        return $this->sorWrite($user, SuiteAttendance::class, 'update');
    }

    public function delete(User $user, SuiteAttendance $record): bool
    {
        return $this->sorWrite($user, SuiteAttendance::class, 'delete');
    }

    public function bulkDelete(User $user, ?SuiteAttendance $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('hr.view');
    }
}
