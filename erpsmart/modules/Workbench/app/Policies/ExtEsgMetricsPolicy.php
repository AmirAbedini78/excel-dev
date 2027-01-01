<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtEsgMetrics;

class ExtEsgMetricsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtEsgMetrics $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtEsgMetrics::class, 'create');
    }

    public function update(User $user, ExtEsgMetrics $record): bool
    {
        return $this->sorWrite($user, ExtEsgMetrics::class, 'update');
    }

    public function delete(User $user, ExtEsgMetrics $record): bool
    {
        return $this->sorWrite($user, ExtEsgMetrics::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtEsgMetrics $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.governance.view');
    }
}
