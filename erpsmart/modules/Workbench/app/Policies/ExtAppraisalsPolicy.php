<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtAppraisals;

class ExtAppraisalsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtAppraisals $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtAppraisals::class, 'create');
    }

    public function update(User $user, ExtAppraisals $record): bool
    {
        return $this->sorWrite($user, ExtAppraisals::class, 'update');
    }

    public function delete(User $user, ExtAppraisals $record): bool
    {
        return $this->sorWrite($user, ExtAppraisals::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtAppraisals $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.people.view');
    }
}
