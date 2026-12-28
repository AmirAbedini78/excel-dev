<?php

namespace Modules\AiBridge\Support;

use Modules\AiBridge\Resources\SorReadResource;
use Modules\Core\Facades\Innoclapps;
use Modules\Users\Models\User;

trait SorPolicy
{
    protected function sorWrite(User $user, string $model, string $verb): bool
    {
        $resource = Innoclapps::resourceByModel($model);
        if (! $resource instanceof SorReadResource || ! $this->allowed($user)) {
            return false;
        }

        return SorWriter::allowed($resource::form(), $verb, $user);
    }

    public function export(User $user): bool
    {
        return $this->allowed($user);
    }
}
