<?php

namespace Modules\PartyCrm\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\PartyCrm\Models\CrmPartyContact;
use Modules\Users\Models\User;

class CrmPartyContactPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, CrmPartyContact $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, CrmPartyContact::class, 'create');
    }

    public function update(User $user, CrmPartyContact $record): bool
    {
        return $this->sorWrite($user, CrmPartyContact::class, 'update');
    }

    public function delete(User $user, CrmPartyContact $record): bool
    {
        return $this->sorWrite($user, CrmPartyContact::class, 'delete');
    }

    public function bulkDelete(User $user, ?CrmPartyContact $record = null): bool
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
