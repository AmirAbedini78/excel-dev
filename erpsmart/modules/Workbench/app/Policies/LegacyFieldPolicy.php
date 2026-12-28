<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\LegacyField;

class LegacyFieldPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, LegacyField $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, LegacyField::class, 'create');
    }

    public function update(User $user, LegacyField $record): bool
    {
        return $this->sorWrite($user, LegacyField::class, 'update');
    }

    public function delete(User $user, LegacyField $record): bool
    {
        return $this->sorWrite($user, LegacyField::class, 'delete');
    }

    public function bulkDelete(User $user, ?LegacyField $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('custom_fields.manage');
    }
}
