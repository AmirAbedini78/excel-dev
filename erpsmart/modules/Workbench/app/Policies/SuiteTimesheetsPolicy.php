<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\SuiteTimesheets;

class SuiteTimesheetsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, SuiteTimesheets $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, SuiteTimesheets::class, 'create');
    }

    public function update(User $user, SuiteTimesheets $record): bool
    {
        return $this->sorWrite($user, SuiteTimesheets::class, 'update');
    }

    public function delete(User $user, SuiteTimesheets $record): bool
    {
        return $this->sorWrite($user, SuiteTimesheets::class, 'delete');
    }

    public function bulkDelete(User $user, ?SuiteTimesheets $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('projects.view');
    }
}
