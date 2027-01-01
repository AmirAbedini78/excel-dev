<?php

namespace Modules\Assistant\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Assistant\Models\AiProposal;
use Modules\Users\Models\User;

class AiProposalPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, AiProposal $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, AiProposal::class, 'create');
    }

    public function update(User $user, AiProposal $record): bool
    {
        return $this->sorWrite($user, AiProposal::class, 'update');
    }

    public function delete(User $user, AiProposal $record): bool
    {
        return $this->sorWrite($user, AiProposal::class, 'delete');
    }

    public function bulkDelete(User $user, ?AiProposal $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('ai.use');
    }
}
