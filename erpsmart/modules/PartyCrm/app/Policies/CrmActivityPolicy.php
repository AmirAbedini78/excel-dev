<?php

namespace Modules\PartyCrm\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\PartyCrm\Models\CrmActivity;
use Modules\Users\Models\User;

class CrmActivityPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, CrmActivity $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, CrmActivity::class, 'create');
    }

    public function update(User $user, CrmActivity $record): bool
    {
        return $this->sorWrite($user, CrmActivity::class, 'update');
    }

    public function delete(User $user, CrmActivity $record): bool
    {
        return $this->sorWrite($user, CrmActivity::class, 'delete');
    }

    public function bulkDelete(User $user, ?CrmActivity $record = null): bool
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
