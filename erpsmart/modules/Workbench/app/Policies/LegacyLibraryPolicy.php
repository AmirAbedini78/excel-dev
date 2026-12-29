<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\LegacyLibrary;

class LegacyLibraryPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, LegacyLibrary $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, LegacyLibrary::class, 'create');
    }

    public function update(User $user, LegacyLibrary $record): bool
    {
        return $this->sorWrite($user, LegacyLibrary::class, 'update');
    }

    public function delete(User $user, LegacyLibrary $record): bool
    {
        return $this->sorWrite($user, LegacyLibrary::class, 'delete');
    }

    public function bulkDelete(User $user, ?LegacyLibrary $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('files.view');
    }
}
