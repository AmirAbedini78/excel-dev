<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\SuiteExpenses;

class SuiteExpensesPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, SuiteExpenses $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, SuiteExpenses::class, 'create');
    }

    public function update(User $user, SuiteExpenses $record): bool
    {
        return $this->sorWrite($user, SuiteExpenses::class, 'update');
    }

    public function delete(User $user, SuiteExpenses $record): bool
    {
        return $this->sorWrite($user, SuiteExpenses::class, 'delete');
    }

    public function bulkDelete(User $user, ?SuiteExpenses $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('expenses.view');
    }
}
