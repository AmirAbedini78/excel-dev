<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\SuiteTickets;

class SuiteTicketsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, SuiteTickets $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, SuiteTickets::class, 'create');
    }

    public function update(User $user, SuiteTickets $record): bool
    {
        return $this->sorWrite($user, SuiteTickets::class, 'update');
    }

    public function delete(User $user, SuiteTickets $record): bool
    {
        return $this->sorWrite($user, SuiteTickets::class, 'delete');
    }

    public function bulkDelete(User $user, ?SuiteTickets $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('service.view');
    }
}
