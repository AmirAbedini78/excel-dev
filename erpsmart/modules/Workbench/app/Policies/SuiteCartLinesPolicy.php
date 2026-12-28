<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\SuiteCartLines;

class SuiteCartLinesPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, SuiteCartLines $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, SuiteCartLines::class, 'create');
    }

    public function update(User $user, SuiteCartLines $record): bool
    {
        return $this->sorWrite($user, SuiteCartLines::class, 'update');
    }

    public function delete(User $user, SuiteCartLines $record): bool
    {
        return $this->sorWrite($user, SuiteCartLines::class, 'delete');
    }

    public function bulkDelete(User $user, ?SuiteCartLines $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('pos.view');
    }
}
