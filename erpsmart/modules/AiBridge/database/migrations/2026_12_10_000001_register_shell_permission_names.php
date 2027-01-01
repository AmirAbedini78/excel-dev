<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const NAMES = [
        'ai.use',
        'ai.actions.approve',
        'accounting.master.view',
        'accounting.master.manage',
        'accounting.view',
        'accounting.reports.view',
        'inventory.view',
        'sales.view',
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
