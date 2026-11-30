<?php

use App\Models\Permission;
use App\Models\Task;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const AKSI = ['view', 'create', 'edit', 'delete'];

    public function up(): void
    {
        $task = Task::firstOrCreate(['name' => 'basts']);

        $permissions = [];
        foreach (self::AKSI as $aksi) {
            $permissions[] = Permission::firstOrCreate(
                ['name' => "{$aksi}.basts", 'guard_name' => 'web'],
                ['task_id' => $task->id]
            );
        }

        // superadmin sudah lolos semua izin; role admin ikut diberi agar menu langsung muncul.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $admin = Role::query()->where('name', 'admin')->where('guard_name', 'web')->first();
        if ($admin) {
            $admin->givePermissionTo($permissions);
            // Menu membaca izin dari cache per user, jadi cache admin dibuang agar menu BAST langsung tampil.
            foreach ($admin->users()->pluck('id') as $userId) {
                Cache::forget("user_permissions_{$userId}");
            }
        }

        $this->bersihkanCache();
    }

    public function down(): void
    {
        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', array_map(fn ($aksi) => "{$aksi}.basts", self::AKSI))
            ->delete();

        Task::query()->where('name', 'basts')->whereDoesntHave('permissions')->delete();

        $this->bersihkanCache();
    }

    private function bersihkanCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Cache::forget('all_permissions');
        Cache::forget('all_roles');
    }
};
