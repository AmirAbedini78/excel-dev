<?php

namespace Modules\PartyCrm\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\PartyCrm\Models\CrmOpportunity;
use Modules\Users\Models\User;

class CrmOpportunityPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, CrmOpportunity $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, CrmOpportunity::class, 'create');
    }

    public function update(User $user, CrmOpportunity $record): bool
    {
        return $this->sorWrite($user, CrmOpportunity::class, 'update');
    }

    public function delete(User $user, CrmOpportunity $record): bool
    {
        return $this->sorWrite($user, CrmOpportunity::class, 'delete');
    }

    public function bulkDelete(User $user, ?CrmOpportunity $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('crm.view');
    }
}
