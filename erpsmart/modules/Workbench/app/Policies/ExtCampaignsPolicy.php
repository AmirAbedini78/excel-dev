<?php

namespace Modules\Workbench\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Modules\AiBridge\Support\SorPolicy;
use Modules\Users\Models\User;
use Modules\Workbench\Models\ExtCampaigns;

class ExtCampaignsPolicy
{
    use HandlesAuthorization, SorPolicy;

    public function viewAny(User $user): bool
    {
        return $this->allowed($user);
    }

    public function view(User $user, ExtCampaigns $record): bool
    {
        return $this->allowed($user);
    }

    public function create(User $user): bool
    {
        return $this->sorWrite($user, ExtCampaigns::class, 'create');
    }

    public function update(User $user, ExtCampaigns $record): bool
    {
        return $this->sorWrite($user, ExtCampaigns::class, 'update');
    }

    public function delete(User $user, ExtCampaigns $record): bool
    {
        return $this->sorWrite($user, ExtCampaigns::class, 'delete');
    }

    public function bulkDelete(User $user, ?ExtCampaigns $record = null): bool
    {
        return false;
    }

    protected function allowed(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('enterprise.growth.view');
    }
}
