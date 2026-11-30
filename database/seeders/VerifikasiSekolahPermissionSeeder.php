<?php

namespace Database\Seeders;

use App\Helpers\MenuHelper;
use App\Models\Permission as AppPermission;
use App\Models\Task;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class VerifikasiSekolahPermissionSeeder extends Seeder
{

    // php artisan db:seed --class=VerifikasiSekolahPermissionSeeder
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $task = Task::firstOrCreate(['name' => 'verifikasi_sekolah']);
        $permissions = collect(['view', 'verifikasi'])->map(function ($action) use ($task) {
            return AppPermission::updateOrCreate(
                [
                    'name' => $action . '.verifikasi_sekolah',
                    'guard_name' => 'web',
                ],
                [
                    'task_id' => $task->id,
                ]
            );
        });

        $sekolahRole = Role::firstOrCreate([
            'name' => 'sekolah',
            'guard_name' => 'web',
        ]);

        $sekolahRole->givePermissionTo($permissions);

        foreach (['superadmin', 'Super Admin', 'admin'] as $roleName) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
            if ($role) {
                $role->givePermissionTo($permissions);
            }
        }

        MenuHelper::clearAllCache();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
