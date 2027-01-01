<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtSignatureRequests;

class ExtSignatureRequestsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtSignatureRequests $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtSignatureRequests::class, 'create');
    }

    public function update(User $user, ExtSignatureRequests $record): bool
    {
        return $this->sorWrite($user, ExtSignatureRequests::class, 'update');
    }

    public function delete(User $user, ExtSignatureRequests $record): bool
    {
        return $this->sorWrite($user, ExtSignatureRequests::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtSignatureRequests $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.knowledge.view');
    }
}
