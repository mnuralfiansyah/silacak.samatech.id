<?php

use App\Models\Permission;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const REPORTS = [
        'laporan_order_sekolah',
        'laporan_progres',
    ];

    public function up(): void
    {
        $oldPermission = Permission::query()
            ->where('name', 'view.customer_orders')
            ->where('guard_name', 'web')
            ->first();

        $tables = config('permission.table_names');
        $columns = config('permission.column_names');
        $permissionKey = $columns['permission_pivot_key'] ?? 'permission_id';
        $roleKey = $columns['role_pivot_key'] ?? 'role_id';
        $modelKey = $columns['model_morph_key'] ?? 'model_id';

        $roleIds = $oldPermission
            ? DB::table($tables['role_has_permissions'])->where($permissionKey, $oldPermission->id)->pluck($roleKey)
            : collect();
        $directGrants = $oldPermission
            ? DB::table($tables['model_has_permissions'])->where($permissionKey, $oldPermission->id)->get()
            : collect();

        foreach (self::REPORTS as $report) {
            $task = Task::firstOrCreate(['name' => $report]);
            $permission = Permission::firstOrCreate(
                ['name' => "view.{$report}", 'guard_name' => 'web'],
                ['task_id' => $task->id]
            );

            foreach ($roleIds as $roleId) {
                DB::table($tables['role_has_permissions'])->insertOrIgnore([
                    $permissionKey => $permission->id,
                    $roleKey => $roleId,
                ]);
            }

            foreach ($directGrants as $grant) {
                $row = (array) $grant;
                $row[$permissionKey] = $permission->id;
                DB::table($tables['model_has_permissions'])->insertOrIgnore($row);
            }
        }

        $userMorph = (new User())->getMorphClass();
        $userIds = $directGrants->where('model_type', $userMorph)->pluck($modelKey);
        if ($roleIds->isNotEmpty()) {
            $userIds = $userIds->merge(
                DB::table($tables['model_has_roles'])
                    ->whereIn($roleKey, $roleIds)
                    ->where('model_type', $userMorph)
                    ->pluck($modelKey)
            );
        }
        foreach ($userIds->unique() as $userId) {
            Cache::forget("user_permissions_{$userId}");
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Cache::forget('all_permissions');
        Cache::forget('all_roles');
    }

    public function down(): void
    {
        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', array_map(fn ($report) => "view.{$report}", self::REPORTS))
            ->delete();

        foreach (self::REPORTS as $report) {
            Task::query()->where('name', $report)->whereDoesntHave('permissions')->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Cache::forget('all_permissions');
        Cache::forget('all_roles');
    }
};
