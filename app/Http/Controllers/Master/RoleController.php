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
use App\Models\Penyedia;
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
        if ($proyekId = \App\Support\ProyekAktif::id()) {
            $query->where(fn ($q) => $q->whereNull('proyek_id')->orWhere('proyek_id', $proyekId));
        }

        return $query;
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

        $query = $this->applyRoleScope(Role::query()->withCount('users'));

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
            return $this->applyRoleScope(Role::query()->withCount('users'));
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

        $validator = Validator::make($request->all(), [
            'name'        => [
                'required',
                'string',
                'max:100',
                Rule::unique('roles', 'name'),
            ],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ], [
            'name.required' => 'Nama role wajib diisi',
            'name.unique'   => 'Nama role sudah digunakan',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)->withInput()
                ->with('error', 'Gagal menambahkan role. Periksa kembali input Anda.');
        }

        try {
            DB::beginTransaction();

            // Cegah non-superadmin membuat role dengan nama dilindungi
            $auth = auth()->user();
            $isSuper = $auth && (method_exists($auth, 'hasRole') && ($auth->hasRole('superadmin') || $auth->hasRole('Super Admin')));
            $requestedName = strtolower(trim($request->name));
            if (!$isSuper && in_array($requestedName, ['superadmin', 'super admin'])) {
                DB::rollBack();
                return redirect()->back()->withInput()->with('error', 'Nama role ini dilindungi.');
            }

            $role = Role::create([
                'name'       => trim($request->name),
                'guard_name' => 'web',
            ]);

            if ($proyekId = \App\Support\ProyekAktif::id()) {
                $role->proyek_id = $proyekId;
                $role->save();
            }

            // Set penyedia_id ke role sesuai user login (jika ada)
            $authUser = auth()->user();
            if ($authUser && $authUser->penyedia_id) {
                $role->penyedia_id = $authUser->penyedia_id;
                $role->save();
            }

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
            $tasks = Task::with('permissions')->orderBy('name')->get();

            // Batasi task/permission list untuk non-superadmin
            // $allowed = $this->getAllowedPermissionNamesForCurrentPenyedia();
            // if (is_array($allowed)) {
            //     $tasks = $tasks->map(function ($t) use ($allowed) {
            //         $t->setRelation('permissions', $t->permissions->whereIn('name', $allowed)->values());
            //         return $t;
            //     })->filter(fn($t) => $t->permissions->isNotEmpty())->values();
            // }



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

        $validator = Validator::make($request->all(), [
            'name'        => [
                'required',
                'string',
                'max:100',
                Rule::unique('roles', 'name')->ignore($role->id),
            ],
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ], [
            'name.required' => 'Nama role wajib diisi',
            'name.unique'   => 'Nama role sudah digunakan',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)->withInput()
                ->with('error', 'Gagal mengupdate role. Periksa kembali input Anda.');
        }

        try {
            DB::beginTransaction();

            $role->update([
                'name' => trim($request->name),
            ]);

            // Cegah non-superadmin mengubah nama role menjadi dilindungi
            $auth = auth()->user();
            $isSuper = $auth && (method_exists($auth, 'hasRole') && ($auth->hasRole('superadmin') || $auth->hasRole('Super Admin')));
            $requestedName = strtolower(trim($request->name));
            if (!$isSuper && in_array($requestedName, ['superadmin', 'super admin'])) {
                DB::rollBack();
                return redirect()->back()->withInput()->with('error', 'Nama role ini dilindungi.');
            }

            // Batasi assignment permission untuk non-superadmin
            // $allowed = $this->getAllowedPermissionNamesForCurrentPenyedia();
            // if (is_array($allowed)) {
            //     $invalid = array_values(array_diff($permissions, $allowed));
            //     if (!empty($invalid)) {
            //         DB::rollBack();
            //         return redirect()->back()->withInput()->with('error', 'Anda tidak berwenang memilih permission: ' . implode(', ', $invalid));
            //     }
            // }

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
            if (in_array($role->name, ['superadmin', 'Super Admin'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Role ini dilindungi dan tidak bisa dihapus'
                ], 422);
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
        $user = auth()->user();
        if (!$user) return [];

        if (method_exists($user, 'hasRole') && ($user->hasRole('superadmin') || $user->hasRole('Super Admin'))) {
            return null; // all allowed
        }

        $penyediaId = $user->penyedia_id ?? null;
        if (!$penyediaId) return [];

        $penyedia = Penyedia::with('owner')->find($penyediaId);
        if (!$penyedia || !$penyedia->owner) return [];

        return $penyedia->owner->getAllPermissions()->pluck('name')->unique()->values()->all();
    }
}
