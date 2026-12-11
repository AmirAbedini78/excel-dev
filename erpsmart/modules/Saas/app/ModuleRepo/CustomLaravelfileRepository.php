<?php

namespace Modules\Saas\ModuleRepo;

use Modules\Core\Module\Module;

class CustomLaravelFileRepository extends CustomFileRepository
{
    /**
     * {@inheritdoc}
     */
    protected function createModule(\Illuminate\Container\Container $app, string $name, string $path): \Nwidart\Modules\Laravel\Module
    {
        return new Module($app, $name, $path);
    }
}
