<?php

namespace App\Http\Controllers\Master;


use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Spatie\Permission\PermissionRegistrar;
use App\Models\Task; // <- pastikan ada
use App\Support\ProyekAktif;
use App\Support\RoleProyek;
use App\Exports\GenericModelExport;
use Maatwebsite\Excel\Facades\Excel;

class RoleController extends Controller
{
    protected function applyRoleScope($query)
    {
        $user = auth()->user();
        if ($user && $user->penyedia_id) {
            $query->where('penyedia_id', $user->penyedia_id);
        }

        // Role bawaan (proyek_id kosong) dipakai semua proyek; role buatan proyek hanya di proyeknya.
        return RoleProyek::terlihat($query);
    }

    /** Jumlah akun per role, hanya akun di proyek aktif (role bawaan dipakai semua proyek). */
    protected function hitungAkun($query)
    {
        $proyekId = ProyekAktif::id();

        return $query->withCount(['users' => fn ($q) => $q->when($proyekId, fn ($q) => $q->where('users.proyek_id', $proyekId))]);
    }
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.roles')->only(['index', 'show']);
        $this->middleware('permission:create.roles')->only(['create', 'store']);
        $this->middleware('permission:edit.roles')->only(['edit', 'update']);
        $this->middleware('permission:delete.roles')->only(['destroy']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage    = $request->get('per_page', 10);
        $sortBy     = $request->get('sort_by', 'created_at');
        $sortOrder  = $request->get('sort_order', 'desc');

        $query = $this->applyRoleScope($this->hitungAkun(Role::query()));

        // Search
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Sorting
        if (!in_array($sortBy, ['name', 'created_at', 'updated_at', 'users_count'])) {
            $sortBy = 'created_at';
        }
        $sortOrder = strtolower($sortOrder) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortOrder);

        $roles = $query->paginate($perPage);

        return view('master.role.index', compact('roles'));
    }

    /**
     * Export daftar role ke Excel.
     */
    public function export(Request $request)
    {
        $columns = ['name'];
        $headings = ['Nama Role', 'Guard', 'Jumlah User', 'Dibuat Pada'];
        $mapper = function ($row) {
            $usersCount = property_exists($row, 'users_count') ? $row->users_count : (method_exists($row, 'users') ? $row->users()->count() : 0);
            return [
                $row->name,
                $row->guard_name,
                $usersCount,
                optional($row->created_at)?->format('Y-m-d H:i:s'),
            ];
        };
        // ensure users_count via withCount similar to index
        $requestWith = clone $request;
        $queryCb = function () {
            return $this->applyRoleScope($this->hitungAkun(Role::query()));
        };
        $export = new GenericModelExport(Role::class, $requestWith, $columns, $headings, 'roles.xlsx', $mapper, [], $queryCb);
        return Excel::download($export, 'roles.xlsx');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // ambil semua Task dengan permission masing-masing

        $user = auth()->user();
        $tasks = Task::when(
            $user && $user->penyedia_id && optional($user->penyedia)->jenis === 'penyedia',
            function ($q) use ($user) {
                // Logic ketika kondisi true
                $q->whereNot('name', 'penyedias');
            }
        )->with('permissions')->orderBy('name')->get();



        // Batasi permission yang terlihat untuk non-superadmin sesuai penyedia
        $allowed = $this->getAllowedPermissionNamesForCurrentPenyedia();
        if (is_array($allowed)) {
            $tasks = $tasks->map(function ($t) use ($allowed) {
                $t->setRelation('permissions', $t->permissions->whereIn('name', $allowed)->values());
                return $t;
            })->filter(function ($t) {
                return $t->permissions->isNotEmpty();
            })->values();
        }

        return view('master.role.create', compact('tasks'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $permissions = $request->input('permissions', []);
        if (!is_array($permissions)) $permissions = [];

        // Role baru selalu milik proyek yang sedang dibuka.
        $proyekId = ProyekAktif::idUntukDataBaru();

        $validator = Validator::make($request->all(), [
            'name'        => $this->aturanNama($proyekId),
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ], [
            'name.required' => 'Nama role wajib diisi',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)->withInput()
                ->with('error', 'Gagal menambahkan role. Periksa kembali input Anda.');
        }

        try {
            DB::beginTransaction();

            // Lewat query builder, bukan Role::create(): Spatie menolak nama yang sudah dipakai
            // proyek lain, padahal nama role cukup unik di dalam satu proyek.
            $authUser = auth()->user();
            $role = Role::query()->create([
                'name'        => trim($request->name),
                'guard_name'  => 'web',
                'proyek_id'   => $proyekId,
                'penyedia_id' => $authUser?->penyedia_id ?: null,
            ]);

            // Batasi assignment permission untuk non-superadmin
            $allowed = $this->getAllowedPermissionNamesForCurrentPenyedia();
            if (is_array($allowed)) {
                $invalid = array_values(array_diff($permissions, $allowed));
                if (!empty($invalid)) {
                    DB::rollBack();
                    return redirect()->back()->withInput()->with('error', 'Anda tidak berwenang memilih permission: ' . implode(', ', $invalid));
                }
            }

            $role->syncPermissions($permissions);
             DB::commit();

             
            cache()->forget('spatie.permission.cache');
            app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            Artisan::call('permission:cache-reset');
Artisan::call('cache:clear');

           

            return redirect()->route('roles.index')
                ->with('success', 'Role "' . $role->name . '" berhasil ditambahkan');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan role: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $role = $this->applyRoleScope(Role::with(['permissions', 'users']))->findOrFail($id);
            $tasks = Task::with('permissions')->orderBy('name')->get();

            // Batasi tampilan task/permission jika non-superadmin
            $allowed = $this->getAllowedPermissionNamesForCurrentPenyedia();
            if (is_array($allowed)) {
                $tasks = $tasks->map(function ($t) use ($allowed) {
                    $t->setRelation('permissions', $t->permissions->whereIn('name', $allowed)->values());
                    return $t;
                })->filter(fn($t) => $t->permissions->isNotEmpty())->values();
            }

            return view('master.role.show', compact('role', 'tasks'));
        } catch (\Exception $e) {
            return redirect()->route('roles.index')
                ->with('error', 'Role tidak ditemukan');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        try {
            $role = $this->applyRoleScope(Role::with('permissions'))->findOrFail($id);
            if (! RoleProyek::bolehKelola($role, auth()->user())) {
                return redirect()->route('roles.index')->with('error', RoleProyek::PESAN_BAWAAN);
            }
            $tasks = Task::with('permissions')->orderBy('name')->get();

            // Non-superadmin hanya melihat izin yang ia miliki sendiri, ditambah izin yang
            // sudah ada di role ini (boleh dilepas, tidak boleh ditambah).
            $allowed = $this->getAllowedPermissionNamesForCurrentPenyedia();
            if (is_array($allowed)) {
                $boleh = array_merge($allowed, $role->permissions->pluck('name')->all());
                $tasks = $tasks->map(function ($t) use ($boleh) {
                    $t->setRelation('permissions', $t->permissions->whereIn('name', $boleh)->values());
                    return $t;
                })->filter(fn($t) => $t->permissions->isNotEmpty())->values();
            }



            // return array('role', 'tasks');
            // return $tasks;
            return view('master.role.edit', compact('role', 'tasks'));
        } catch (\Exception $e) {
            return redirect()->route('roles.index')
                ->with('error', 'Role tidak ditemukan');
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $permissions = $request->input('permissions', []);
        if (!is_array($permissions)) $permissions = [];

        $role = $this->applyRoleScope(Role::query())->findOrFail($id);

        // Role bawaan (admin, sekolah, kurir, superadmin) dipakai semua proyek: hanya superadmin
        // semua proyek yang boleh mengubahnya, supaya admin satu proyek tidak mengubah proyek lain.
        if (! RoleProyek::bolehKelola($role, auth()->user())) {
            return redirect()->route('roles.index')->with('error', RoleProyek::PESAN_BAWAAN);
        }

        $validator = Validator::make($request->all(), [
            'name'        => $this->aturanNama($role->proyek_id ? (int) $role->proyek_id : null, $role),
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ], [
            'name.required' => 'Nama role wajib diisi',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)->withInput()
                ->with('error', 'Gagal mengupdate role. Periksa kembali input Anda.');
        }

        // Nama role bawaan dipakai kode aplikasi, jadi tidak boleh diganti.
        if (in_array($role->name, RoleProyek::BAWAAN, true) && trim($request->name) !== $role->name) {
            return redirect()->back()->withInput()->with('error', 'Nama role bawaan "' . $role->name . '" tidak bisa diubah.');
        }

        // Tidak boleh menambahkan izin yang tidak dimiliki sendiri. Izin lama yang memang sudah
        // ada di role ini boleh tetap dicentang.
        $allowed = $this->getAllowedPermissionNamesForCurrentPenyedia();
        if (is_array($allowed)) {
            $invalid = array_values(array_diff($permissions, $allowed, $role->permissions()->pluck('name')->all()));
            if (! empty($invalid)) {
                return redirect()->back()->withInput()->with('error', 'Anda tidak berwenang memilih permission: ' . implode(', ', $invalid));
            }
        }

        try {
            DB::beginTransaction();

            $role->update([
                'name' => trim($request->name),
            ]);

            $role->syncPermissions($permissions);

            DB::commit();
            cache()->forget('spatie.permission.cache');
            app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            Artisan::call('permission:cache-reset');
Artisan::call('cache:clear');


            // DB::commit();

            return redirect()->route('roles.index')
                ->with('success', 'Role "' . $role->name . '" berhasil diupdate');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mengupdate role: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            $role = $this->applyRoleScope(Role::query())->findOrFail($id);
            if (in_array($role->name, RoleProyek::BAWAAN, true)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Role bawaan "' . $role->name . '" dipakai aplikasi dan tidak bisa dihapus'
                ], 422);
            }
            if (! RoleProyek::bolehKelola($role, auth()->user())) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => RoleProyek::PESAN_BAWAAN,
                ], 403);
            }

            $role->delete();
            DB::commit();


            cache()->forget('spatie.permission.cache');
            app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            Artisan::call('permission:cache-reset');
Artisan::call('cache:clear');
            

            return response()->json([
                'success' => true,
                'message' => 'Role "' . $role->name . '" berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus role',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Return daftar permission.name yang diperbolehkan untuk penyedia saat ini (non-superadmin).
     * - Superadmin -> return null (artinya semua diizinkan)
     * - Jika tidak ada penyedia -> []
     */
    protected function getAllowedPermissionNamesForCurrentPenyedia(): ?array
    {
        // Superadmin: semua. Akun penyedia: izin owner penyedianya. Akun lain (admin proyek):
        // izin yang ia miliki sendiri, supaya tidak bisa membuat role yang lebih kuat dari dirinya.
        return RoleProyek::izinBolehDiberikan(auth()->user());
    }

    /** Aturan nama role: tidak memakai nama role bawaan, dan unik di proyeknya (boleh sama dengan proyek lain). */
    protected function aturanNama(?int $proyekId, ?Role $role = null): array
    {
        return [
            'required',
            'string',
            'max:100',
            function ($attribute, $value, $fail) use ($proyekId, $role) {
                $nama = trim((string) $value);
                $tetap = $role && mb_strtolower($role->name) === mb_strtolower($nama);
                if (! $tetap && RoleProyek::namaDicadangkan($nama)) {
                    $fail('Nama "' . $nama . '" dipakai role bawaan sistem. Pakai nama lain.');
                } elseif (RoleProyek::namaDipakai($nama, $proyekId, $role?->id)) {
                    $fail('Nama role sudah digunakan');
                }
            },
        ];
    }
}
