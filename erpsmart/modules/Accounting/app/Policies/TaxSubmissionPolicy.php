<?php

namespace Modules\Accounting\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\Accounting\Models\TaxSubmission;
use Modules\Users\Models\User;

class TaxSubmissionPolicy
{
    use HandlesAuthorization, \Modules\AiBridge\Support\SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, TaxSubmission $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, TaxSubmission::class, 'create');
    }

    public function update(User $user, TaxSubmission $record): bool
    {
        return $this->sorWrite($user, TaxSubmission::class, 'update');
    }

    public function delete(User $user, TaxSubmission $record): bool
    {
        return $this->sorWrite($user, TaxSubmission::class, 'delete');
    }

    public function bulkDelete(User $user, ?TaxSubmission $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->can('accounting.view');
    }
}
