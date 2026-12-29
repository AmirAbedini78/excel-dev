<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\LegacyNote;

class LegacyNotePolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, LegacyNote $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, LegacyNote::class, 'create');
    }

    public function update(User $user, LegacyNote $record): bool
    {
        return $this->sorWrite($user, LegacyNote::class, 'update');
    }

    public function delete(User $user, LegacyNote $record): bool
    {
        return $this->sorWrite($user, LegacyNote::class, 'delete');
    }

    public function bulkDelete(User $user, ?LegacyNote $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('notes.view');
    }
}
