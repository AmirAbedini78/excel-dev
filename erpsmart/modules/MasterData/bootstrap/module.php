<?php

use Illuminate\Contracts\Foundation\Application;
use Modules\Core\Facades\Module;

return Module::configure('masterdata')
    ->onDeleteResetMigrations()
    ->enabled(function (Application $app) {
        //
    })
    ->disabled(function (Application $app) {
        //
    })
    ->deleted(function (Application $app) {
        //
    });
