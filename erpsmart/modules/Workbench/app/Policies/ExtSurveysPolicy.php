<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtSurveys;

class ExtSurveysPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtSurveys $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtSurveys::class, 'create');
    }

    public function update(User $user, ExtSurveys $record): bool
    {
        return $this->sorWrite($user, ExtSurveys::class, 'update');
    }

    public function delete(User $user, ExtSurveys $record): bool
    {
        return $this->sorWrite($user, ExtSurveys::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtSurveys $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.growth.view');
    }
}
