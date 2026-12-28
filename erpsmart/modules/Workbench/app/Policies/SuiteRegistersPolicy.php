<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\SuiteRegisters;

class SuiteRegistersPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, SuiteRegisters $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, SuiteRegisters::class, 'create');
    }

    public function update(User $user, SuiteRegisters $record): bool
    {
        return $this->sorWrite($user, SuiteRegisters::class, 'update');
    }

    public function delete(User $user, SuiteRegisters $record): bool
    {
        return $this->sorWrite($user, SuiteRegisters::class, 'delete');
    }

    public function bulkDelete(User $user, ?SuiteRegisters $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('pos.view');
    }
}
