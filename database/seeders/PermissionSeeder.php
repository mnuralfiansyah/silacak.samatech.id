<?php

namespace Database\Seeders;




use App\Models\Permission;

use App\Models\User;
use Illuminate\Support\Facades\Hash;


use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

// gunakan model milik aplikasi yang sudah ditambah kolom task_id
use App\Models\Task;
use App\Models\Permission as AppPermission;

class PermissionSeeder extends Seeder
{
    /**
     * php artisan db:seed --class=PermissionSeeder
     */
    public function run(): void
    {
        // Bersihkan cache Spatie
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Daftar task (module) dan actions (permissions) yang dimiliki setiap task
        $modules = [
            // Dashboard
            'dashboard' => ['view'],

            // Inbound
            'purchase_orders'       => ['view', 'create', 'edit', 'delete', 'harga', 'verifikasi', 'unverifikasi'],
            // 'vendor_labelings'      => ['view', 'create', 'edit', 'delete','harga','verifikasi','unverifikasi'],
            // 'surat_jalan_vendors'   => ['view', 'create', 'edit', 'delete','harga','verifikasi','unverifikasi'],
            'receiving_barangs'     => ['view', 'create', 'edit', 'delete', 'harga', 'verifikasi', 'unverifikasi'],
            // 'inbound_summary'       => ['view'],

            // Outbound
            'customer_orders'       => ['view', 'create', 'edit', 'delete', 'harga', 'verifikasi', 'unverifikasi'],
            'verifikasi_sekolah'    => ['view', 'verifikasi'],
            'basts'                => ['view', 'create', 'edit', 'delete'],

            'ekstra_orders'       => ['view', 'create', 'edit', 'delete', 'harga', 'verifikasi', 'unverifikasi'],



            'picking_packings'      => ['view', 'create', 'edit', 'delete', 'harga', 'verifikasi', 'unverifikasi'],
            'pengeluaran_barangs'   => ['view', 'create', 'edit', 'delete', 'harga', 'verifikasi', 'unverifikasi'],
            'surat_jalan_customers' => ['view', 'create', 'edit', 'delete', 'harga', 'verifikasi', 'unverifikasi'],
            // 'delivery_trackings'    => ['view', 'create', 'edit', 'delete','harga','verifikasi','unverifikasi'],
            // 'delivery_verifications' => ['view', 'create', 'edit', 'delete','harga','verifikasi','unverifikasi'],
            // 'outbound_summary'      => ['view'],

            // Pindah Antar Gudang
            // 'pengeluaran_antar_gudangs' => ['view', 'create', 'edit', 'delete','harga','verifikasi','unverifikasi'],
            // 'penerimaan_antar_gudangs'  => ['view', 'create', 'edit', 'delete','harga','verifikasi','unverifikasi'],

            // Repacking
            // 'pecah_kolis'           => ['view', 'create', 'edit', 'delete','harga','verifikasi','unverifikasi'],
            // 'repacking_parent'      => ['view'],
            // 'repacking_report'      => ['view'],

            // QR Code
            // 'qr_codes'              => ['view', 'create', 'edit', 'delete','harga','verifikasi','unverifikasi'],

            // Master Data
            'barangs'               => ['view', 'create', 'edit', 'delete', 'harga'],
            'vendors'               => ['view', 'create', 'edit', 'delete'],
            'ekspedisis'            => ['view', 'create', 'edit', 'delete'],
            'kurirs'                => ['view', 'create', 'edit', 'delete'],


            'customers'             => ['view', 'create', 'edit', 'delete'],
            'siswas'                => ['view', 'create', 'edit', 'delete'],
            'gudangs'               => ['view', 'create', 'edit', 'delete'],
            'kategori_barangs'      => ['view', 'create', 'edit', 'delete'],
            'satuan_barangs'        => ['view', 'create', 'edit', 'delete'],


            'penyedias'             => ['view', 'create', 'edit', 'delete'],


            'settings'               => ['view',  'edit',],
            'kotas'                 => ['view', 'create', 'edit', 'delete'],
            'kecamatans'            => ['view', 'create', 'edit', 'delete'],
            'users'                 => ['view', 'create', 'edit', 'delete', 'harga', 'verifikasi', 'unverifikasi'],
            'roles'                 => ['view', 'create', 'edit', 'delete', 'harga', 'verifikasi', 'unverifikasi'],

            // Stock
            'stock_per_barang'      => ['view'],
            'stock_per_qr'          => ['view'],
            'stock_per_gudang'      => ['view'],
            'stock_movement'        => ['view'],

            // Tracking
            'tracking_qr_traceability' => ['view'],
            'tracking_order'           => ['view'],
            'tracking_audit_log'       => ['view'],

            // Laporan
            'laporan_order_sekolah' => ['view'],
            'laporan_progres'        => ['view'],
            'laporan_sorting_kategori' => ['view'],
            'laporan_sorting_sekolah'  => ['view'],
            'laporan_inbound'       => ['view', 'export'],
            'laporan_outbound'      => ['view', 'export'],
            'laporan_stock'         => ['view', 'export'],
            'laporan_distribusi'    => ['view', 'export'],
        ];

        // 1) Buat Task dan Permissions per Task (1 task memiliki beberapa permission)
        foreach ($modules as $taskName => $actions) {

            if ($taskName == 'customer_orders') {
                $task = Task::firstOrCreate(['name' => 'sekolah_orders']);
            } else {
                $task = Task::firstOrCreate(['name' => $taskName]);
            }


            foreach ($actions as $action) {
                // Nama permission: "{task}.{action}" -> contoh: "users.view"
                AppPermission::firstOrCreate([
                    'name'       => "{$action}.{$taskName}",
                    'guard_name' => 'web',
                    'task_id'    => $task->id,
                ]);
            }
        }

        // 2) Buat Roles
        $superadminRole     = Role::firstOrCreate(['name' => 'superadmin']);
        $adminRole          = Role::firstOrCreate(['name' => 'admin']);
        $sekolahRole        = Role::firstOrCreate(['name' => 'sekolah']);
        // $warehouseMgrRole   = Role::firstOrCreate(['name' => 'warehouse_manager']);
        // $staffRole          = Role::firstOrCreate(['name' => 'staff']);
        // $viewerRole         = Role::firstOrCreate(['name' => 'viewer']);

        $viewerRole         = Role::firstOrCreate(['name' => 'kurir']);

        // 3) Bagi Permissions ke Roles
        // Superadmin: semua permission
        $superadminRole->syncPermissions(AppPermission::all());

        // Admin: semua kecuali manajemen user/role (sesuai kebutuhanmu)
        $adminPermissions = AppPermission::query()
            ->where('name', 'not like', 'users.%')
            ->where('name', 'not like', 'roles.%')
            ->get();
        $adminRole->syncPermissions($adminPermissions);

        $sekolahRole->syncPermissions(
            AppPermission::query()
                ->whereIn('name', [
                    'view.verifikasi_sekolah',
                    'verifikasi.verifikasi_sekolah',
                ])
                ->get()
        );

        // Warehouse Manager: fokus operasi gudang
        $warehousePermissions = AppPermission::query()
            ->where(function ($q) {
                $q->where('name', 'like', 'purchase_orders.%')
                    ->orWhere('name', 'like', 'vendor_labelings.%')
                    ->orWhere('name', 'like', 'surat_jalan_vendors.%')
                    ->orWhere('name', 'like', 'receiving_barangs.%')
                    ->orWhere('name', 'like', 'inbound_summary.%')
                    ->orWhere('name', 'like', 'customer_orders.%')
                    ->orWhere('name', 'like', 'picking_packings.%')
                    ->orWhere('name', 'like', 'surat_jalan_customers.%')
                    ->orWhere('name', 'like', 'delivery_trackings.%')
                    ->orWhere('name', 'like', 'delivery_verifications.%')
                    ->orWhere('name', 'like', 'outbound_summary.%')
                    ->orWhere('name', 'like', 'pecah_kolis.%')
                    ->orWhere('name', 'like', 'repacking_parent.%')
                    ->orWhere('name', 'like', 'repacking_report.%')
                    ->orWhere('name', 'like', 'qr_codes.%')
                    ->orWhere('name', 'like', 'barangs.%')
                    ->orWhere('name', 'like', 'vendors.%')
                    ->orWhere('name', 'like', 'customers.%')
                    ->orWhere('name', 'like', 'gudangs.%')
                    ->orWhere('name', 'like', 'stock_per_%')
                    ->orWhere('name', 'like', 'stock_movement.%')
                    ->orWhere('name', 'like', 'dashboard.%')
                    ->orWhere('name', 'like', 'laporan_%');
            })
            ->get();
        // $warehouseMgrRole->syncPermissions($warehousePermissions);

        // // Staff: hanya view & create
        // $staffPermissions = AppPermission::query()
        //     ->where(function ($q) {
        //         $q->where('name', 'like', '%.view')
        //             ->orWhere('name', 'like', '%.create');
        //     })
        //     ->get();
        // $staffRole->syncPermissions($staffPermissions);

        // // Viewer: hanya view
        // $viewerPermissions = AppPermission::query()
        //     ->where('name', 'like', '%.view')
        //     ->get();
        // $viewerRole->syncPermissions($viewerPermissions);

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



        // 4) Cache optional (boleh dihapus bila tak perlu)
        Cache::forget('spatie.permission.cache');
        Cache::remember('all_permissions', 86400, fn() => AppPermission::all());
        Cache::remember('all_roles', 86400, fn() => Role::with('permissions')->get());
    }
}
