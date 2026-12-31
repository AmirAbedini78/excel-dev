<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const NAMES = [
        'systems.view',
        'systems.update',
        'systems.secrets',
        'notes.view',
        'phonebook.view',
        'files.view',
        'notes.create',
        'notes.update',
        'notes.delete',
        'phonebook.create',
        'phonebook.update',
        'phonebook.delete',
        'files.upload',
        'files.delete',
        'files.attach',
    ];

    public function up(): void
    {
        $now = now();
        $table = DB::table(config('permission.table_names.permissions'));
        foreach (self::NAMES as $name) {
            $table->insertOrIgnore([
                'name' => $name,
                'guard_name' => 'sanctum',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Preserve existing permission records and administrator grants on rollback.
    }
};
