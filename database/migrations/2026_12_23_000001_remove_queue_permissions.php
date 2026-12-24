<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * The queue section is gone from the admin panel: its permissions and their
 * grants are removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        $tables = config('permission.table_names');

        DB::transaction(function () use ($tables): void {
            $ids = DB::table($tables['permissions'])
                ->whereIn('name', ['queue.view', 'queue.manage'])
                ->where('guard_name', 'web')
                ->pluck('id');

            DB::table($tables['role_has_permissions'])->whereIn('permission_id', $ids)->delete();
            DB::table($tables['model_has_permissions'])->whereIn('permission_id', $ids)->delete();
            DB::table($tables['permissions'])->whereIn('id', $ids)->delete();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Nothing checks these permissions any more.
    }
};
