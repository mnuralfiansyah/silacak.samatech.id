<?php

use App\Models\Permission;
use App\Models\Task;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('satuan_barangs', function (Blueprint $table) {
            $table->id();
            $table->string('nama_satuan')->unique();
            $table->text('deskripsi')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('last_updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Pertahankan nilai satuan lama, termasuk satuan khusus hasil impor.
        $satuan = DB::table('barangs')->whereNotNull('satuan')->distinct()->pluck('satuan')
            ->merge(['pcs', 'unit', 'box', 'pack', 'lusin', 'kg', 'liter'])->unique();
        foreach ($satuan as $nama) {
            if (trim($nama) !== '') {
                DB::table('satuan_barangs')->insertOrIgnore([
                    'nama_satuan' => $nama, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        $taskId = Task::firstOrCreate(['name' => 'satuan_barangs'])->id;
        foreach (['view', 'create', 'edit', 'delete'] as $action) {
            $permissionId = Permission::firstOrCreate([
                'name' => "$action.satuan_barangs", 'guard_name' => 'web',
            ], ['task_id' => $taskId])->id;
            $oldId = DB::table('permissions')->where('name', "$action.kategori_barangs")->where('guard_name', 'web')->value('id');
            if ($oldId) {
                foreach (['role_has_permissions', 'model_has_permissions'] as $table) {
                    foreach (DB::table($table)->where('permission_id', $oldId)->get() as $row) {
                        DB::table($table)->insertOrIgnore(array_merge((array) $row, ['permission_id' => $permissionId]));
                    }
                }
            }
        }
        $this->bersihkanCache();
    }

    public function down(): void
    {
        $ids = DB::table('permissions')->whereIn('name', array_map(fn ($action) => "$action.satuan_barangs", ['view', 'create', 'edit', 'delete']))->pluck('id');
        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
        DB::table('tasks')->where('name', 'satuan_barangs')->delete();
        Schema::dropIfExists('satuan_barangs');
        $this->bersihkanCache();
    }

    private function bersihkanCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Cache::forget('all_permissions');
        Cache::forget('all_roles');
        foreach (DB::table('users')->pluck('id') as $id) {
            Cache::forget("user_permissions_{$id}");
        }
    }
};
