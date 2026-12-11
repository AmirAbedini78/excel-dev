<?php

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Hash;
use Modules\Users\Models\User;

if (User::count() === 0) {
    User::unguarded(function () {
        User::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
            'timezone' => 'Asia/Tehran',
            'password' => Hash::make('AdminLocal!234'),
            'super_admin' => true,
            'access_api' => true,
            'date_format' => 'Y-m-d',
            'time_format' => 'H:i',
        ]);
    });
    echo "ADMIN_CREATED\n";
} else {
    echo 'ADMIN_EXISTS count='.User::count()."\n";
}
