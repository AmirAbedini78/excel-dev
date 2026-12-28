<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtApplicants;

class ExtApplicantsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtApplicants $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtApplicants::class, 'create');
    }

    public function update(User $user, ExtApplicants $record): bool
    {
        return $this->sorWrite($user, ExtApplicants::class, 'update');
    }

    public function delete(User $user, ExtApplicants $record): bool
    {
        return $this->sorWrite($user, ExtApplicants::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtApplicants $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.people.view');
    }
}
