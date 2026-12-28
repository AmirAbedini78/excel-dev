<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtTransfers;

class ExtTransfersPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtTransfers $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtTransfers::class, 'create');
    }

    public function update(User $user, ExtTransfers $record): bool
    {
        return $this->sorWrite($user, ExtTransfers::class, 'update');
    }

    public function delete(User $user, ExtTransfers $record): bool
    {
        return $this->sorWrite($user, ExtTransfers::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtTransfers $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.warehouse.view');
    }
}
