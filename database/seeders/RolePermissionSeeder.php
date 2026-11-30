<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Task;
use App\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RolePermissionSeeder extends Seeder
{

    // php artisan db:seed --class=RolePermissionSeeder
    public function run(): void
    {
        // Task list
        $task = Task::firstOrCreate(['name' => 'user']);

        // Buat permissions dengan task_id
        $actions = ['view', 'create', 'edit', 'delete'];
        foreach ($actions as $action) {
            Permission::firstOrCreate([
                'name' => $task->name . '.' . $action,
                'guard_name' => 'web',
                'task_id' => $task->id
            ]);
        }

        // Role
        $superadminRole = Role::firstOrCreate(['name' => 'superadmin']);
        $adminRole      = Role::firstOrCreate(['name' => 'admin']);

        // Assign
        // $superadminRole->syncPermissions(Permission::all());
        $adminRole->syncPermissions([
            $task->name . '.view',
            $task->name . '.edit',
        ]);

        // Buat user
        $superadmin = User::firstOrCreate(
            ['email' => 'superadmin@superadmin.com'],
            [
                'name' => 'Super Admin',
                'username' => 'superadmin',
                'password' => Hash::make('superadmin'),
            ]
        );
        $superadmin->assignRole($superadminRole);

        $admin = User::firstOrCreate(
            ['email' => 'admin@samatech.com'],
            [
                'name' => 'Admin',
                'username' => 'admin',
                'password' => Hash::make('admin')
            ]
        );
        $admin->assignRole($adminRole);
    }
}
