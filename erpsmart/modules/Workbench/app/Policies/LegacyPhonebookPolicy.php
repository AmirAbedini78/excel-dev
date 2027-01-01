<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\LegacyPhonebook;

class LegacyPhonebookPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, LegacyPhonebook $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, LegacyPhonebook::class, 'create');
    }

    public function update(User $user, LegacyPhonebook $record): bool
    {
        return $this->sorWrite($user, LegacyPhonebook::class, 'update');
    }

    public function delete(User $user, LegacyPhonebook $record): bool
    {
        return $this->sorWrite($user, LegacyPhonebook::class, 'delete');
    }

    public function bulkDelete(User $user, ?LegacyPhonebook $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('phonebook.view');
    }
}
