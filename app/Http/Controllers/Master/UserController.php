<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Helpers\MenuHelper;
use App\Models\Customer;
use App\Models\User;
use App\Exports\GenericModelExport;
use App\Support\ProyekAktif;
use App\Support\RoleProyek;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Maatwebsite\Excel\Facades\Excel;

class UserController extends Controller
{
    public const PESAN_ROLE_PROYEK_LAIN = 'Role ini bukan role bawaan dan bukan role proyek ini, jadi tidak bisa dipilih.';

    public const PESAN_PILIH_PROYEK ='Akun selain superadmin wajib terhubung ke proyek (tanpa proyek tidak bisa login). '
        . 'Anda sedang di mode Semua Proyek: pilih proyeknya dulu di navbar, lalu buat akunnya.';

    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.users')->only(['index', 'show']);
        $this->middleware('permission:create.users')->only(['create', 'store']);
        $this->middleware('permission:edit.users')->only(['edit', 'update']);
        $this->middleware('permission:delete.users')->only(['destroy']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage    = (int) $request->get('per_page', 10);
        $sortBy     = $request->get('sort_by', 'created_at');
        $sortOrder  = strtolower($request->get('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';

        // $query = User::query()->with('roles');

         $query = $this->applyPenyediaScope(User::dalamProyekAktif(), $request->user());

         $query->with('roles');


        // Search by name/email
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('username', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%");
            });
        }

        // Filter by role (role_id)
        if ($request->filled('role_id')) {
            $roleId = $request->role_id;
            $query->whereHas('roles', function ($q) use ($roleId) {
                $q->where('id', $roleId);
            });
        }

        // Sorting whitelist
        if (!in_array($sortBy, ['name', 'email', 'created_at', 'updated_at'])) {
            $sortBy = 'created_at';
        }
        $query->orderBy($sortBy, $sortOrder);

        $users = $query->paginate($perPage);

        // Untuk filter dropdown role di view
        $authIsSuperadmin = $request->user()
            && ($request->user()->hasRole('superadmin') || $request->user()->hasRole('Super Admin'));
        // Role bawaan + role proyek ini saja (role buatan proyek lain tidak terlihat).
        $roles = RoleProyek::bolehDipilih(Role::query(), $request->user())
            ->orderBy('roles.name')
            ->get(['roles.id', 'roles.name']);

        return view('master.user.index', compact('users', 'roles'));
    }

    /**
     * Export daftar user ke Excel.
     */
    public function export(Request $request)
    {
        $columns = ['name','username','email'];
        $headings = ['Nama','Username','Email','Roles','Verifikasi Email','Dibuat Pada'];
        $mapper = function ($row) {
            $roles = method_exists($row, 'roles') ? $row->roles->pluck('name')->implode(', ') : '';
            return [
                $row->name,
                $row->username,
                $row->email,
                $roles,
                optional($row->email_verified_at)?->format('Y-m-d H:i:s'),
                optional($row->created_at)?->format('Y-m-d H:i:s'),
            ];
        };
        $queryCb = function () use ($request) {
            $query = $this->applyPenyediaScope(User::dalamProyekAktif(), $request->user());

            if ($request->filled('search')) {
                $s = trim($request->search);
                $query->where(function ($q) use ($s) {
                    $q->where('name', 'like', "%{$s}%")
                        ->orWhere('username', 'like', "%{$s}%")
                        ->orWhere('email', 'like', "%{$s}%");
                });
            }

            if ($request->filled('role_id')) {
                $roleId = $request->role_id;
                $query->whereHas('roles', function ($q) use ($roleId) {
                    $q->where('id', $roleId);
                });
            }

            return $query;
        };

        $export = new GenericModelExport(User::class, $request, $columns, $headings, 'users.xlsx', $mapper, ['roles'], $queryCb);
        return Excel::download($export, 'users.xlsx');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Ambil user yang sedang login
        $user = auth()->user();

        // Cek apakah user login punya role superadmin
        $authIsSuperadmin = $user && ($user->hasRole('superadmin') || $user->hasRole('Super Admin'));

        // Role bawaan + role proyek ini. Role superadmin hanya untuk superadmin.
        $roles = RoleProyek::bolehDipilih(Role::query(), $user)
            ->orderBy('roles.name')
            ->get(['roles.id', 'roles.name']);

        $penyedias = \App\Models\Penyedia::orderBy('nama_penyedia')->get(['id','nama_penyedia']);
        $customers = $this->applyPenyediaScope(Customer::orderBy('nama_customer'), $user)
            ->get(['id', 'nama_customer', 'jenis_sekolah']);

        return view('master.user.create', compact('roles','penyedias','authIsSuperadmin','customers'));
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        foreach (['penyedia_id', 'customer_id'] as $field) {
            if ($request->input($field) === 'null') {
                $request->merge([$field => null]);
            }
        }

        $auth = auth()->user();
        $authIsSuperadmin = $auth && ($auth->hasRole('superadmin') || $auth->hasRole('Super Admin'));
        $authRestrictsByPenyedia = $this->restrictsByPenyedia($auth);

        $selectedRole = Role::find($request->role_id);
        $isSekolahRole = $selectedRole && $selectedRole->name === 'sekolah';
        $customerExistsRule = Rule::exists('customers', 'id');
        if (!$authIsSuperadmin && $auth?->penyedia_id) {
            $customerExistsRule->where('penyedia_id', $auth->penyedia_id);
        }

        $validator = Validator::make($request->all(), [
            'name'     => ['required', 'string', 'max:255'],
            'username'  => ['required', 'string', 'max:255', Rule::unique('users', 'username')->whereNull('deleted_at')],
            'email'     => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'password' => ['required', 'string', 'min:8'],
            'role_id'  => ['required', 'integer', 'exists:roles,id'],
            // penyedia_id wajib hanya untuk user yang memang dibatasi penyedia.
            'penyedia_id' => [$authRestrictsByPenyedia ? 'required' : 'nullable','integer','exists:penyedias,id'],
            'customer_id' => [$isSekolahRole ? 'required' : 'nullable', 'integer', $customerExistsRule],
        ], [
            'name.required'     => 'Nama wajib diisi',
            'email.required'    => 'Email wajib diisi',
            'email.email'       => 'Format email tidak valid',
            'email.unique'      => 'Email sudah digunakan',
            'password.required' => 'Password wajib diisi',
            'password.min'      => 'Password minimal 8 karakter',
            'role_id.required'  => 'Role wajib dipilih',
            'role_id.exists'    => 'Role tidak ditemukan',
            'penyedia_id.required' => 'Penyedia wajib dipilih',
            'penyedia_id.integer' => 'Penyedia tidak valid',
            'penyedia_id.exists' => 'Penyedia tidak ditemukan',
            'customer_id.required' => 'Sekolah wajib dipilih untuk role sekolah',
        ]);

        if ($validator->fails()) {
            // return json_decode(json_encode($validator));
            return redirect()->back()
                ->withErrors($validator)->withInput()
                ->with('error', 'Gagal menambahkan user. Periksa kembali input Anda.');
        }

        try {
            DB::beginTransaction();

            // Tentukan penyedia untuk user baru
            $penyediaId = $authIsSuperadmin ? ($request->penyedia_id ?: null) : ($auth->penyedia_id ?? null);
            if ($authRestrictsByPenyedia && !$penyediaId) {
                throw new \RuntimeException('penyedia_id wajib untuk non-superadmin');
            }

            $role = Role::findOrFail($request->role_id);
            if (!$authIsSuperadmin && in_array($role->name, ['superadmin','Super Admin'])) {
                DB::rollBack();
                return redirect()->back()->withInput()->with('error', 'Anda tidak berwenang memilih role Super Admin.');
            }
            // Hanya role bawaan atau role proyek ini; role buatan proyek lain tidak bisa dipakai.
            if (! RoleProyek::bolehDipilihId($role->id, $auth)) {
                DB::rollBack();
                return redirect()->back()->withInput()->with('error', self::PESAN_ROLE_PROYEK_LAIN);
            }

            // Selain superadmin, akun wajib punya proyek (tanpa proyek tidak bisa login). Akun baru
            // otomatis milik proyek aktif; di mode Semua Proyek belum ada proyek yang dipilih.
            if (! in_array($role->name, ['superadmin', 'Super Admin'], true) && ! ProyekAktif::id() && ProyekAktif::perluSaring()) {
                DB::rollBack();
                return redirect()->back()->withInput()->with('error', self::PESAN_PILIH_PROYEK);
            }

            // Buat user
            $user = User::create([
                'name'     => trim($request->name),
                'username'     => trim($request->username),
                'email'    => trim($request->email),
                'password' => $request->password, // otomatis hashed via casts di model
                'penyedia_id' => $penyediaId,
                'customer_id' => $role->name === 'sekolah' ? $request->customer_id : null,
            ]);

            // Assign role dari role_id (non-superadmin tidak boleh assign Super Admin). Objek role,
            // bukan nama: nama role boleh sama di proyek lain.
            $user->syncRoles([$role]); // gunakan sync agar single role
            MenuHelper::clearUserCache($user->id);

            DB::commit();

            return redirect()->route('users.index')
                ->with('success', 'User "' . $user->name . '" berhasil ditambahkan');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan user: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $user = User::dalamProyekAktif()->with('roles')->findOrFail($id);
            return view('master.user.show', compact('user'));
        } catch (\Throwable $e) {
            return redirect()->route('users.index')
                ->with('error', 'User tidak ditemukan');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        try {
            $authUser = auth()->user();
            $authIsSuperadmin = $authUser && ($authUser->hasRole('superadmin') || $authUser->hasRole('Super Admin'));

            // Ambil user yang mau diedit
            $user = User::dalamProyekAktif()->with('roles')->findOrFail($id);
            $userIsSuperadmin = $user->hasRole('superadmin') || $user->hasRole('Super Admin');

            // Jika user bukan superadmin mencoba mengedit superadmin, tolak
            if (!$authIsSuperadmin && $userIsSuperadmin) {
                return redirect()->route('users.index')
                    ->with('error', 'Anda tidak berwenang mengedit user superadmin.');
            }

            // Role bawaan + role proyek akun ini (hide superadmin jika bukan superadmin)
            $roles = ProyekAktif::pakai($user->proyek_id ?: ProyekAktif::id(), fn () => RoleProyek::bolehDipilih(Role::query(), $authUser)
                ->orderBy('roles.name')
                ->get(['roles.id', 'roles.name']));

            // Ambil role_id pertama (jika multi-role)
            $currentRoleId = optional($user->roles->first())->id;
            $penyedias = \App\Models\Penyedia::orderBy('nama_penyedia')->get(['id','nama_penyedia']);
            $customers = $this->applyPenyediaScope(Customer::orderBy('nama_customer'), $authUser)
                ->get(['id', 'nama_customer', 'jenis_sekolah']);

            return view('master.user.edit', compact('user', 'roles', 'currentRoleId','penyedias','authIsSuperadmin','customers'));
        } catch (\Throwable $e) {
            return redirect()->route('users.index')
                ->with('error', 'User tidak ditemukan');
        }
    }


    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        foreach (['penyedia_id', 'customer_id'] as $field) {
            if ($request->input($field) === 'null') {
                $request->merge([$field => null]);
            }
        }

        $user = User::dalamProyekAktif()->findOrFail($id);

        $auth = auth()->user();
        $authIsSuperadmin = $auth && ($auth->hasRole('superadmin') || $auth->hasRole('Super Admin'));
        $authRestrictsByPenyedia = $this->restrictsByPenyedia($auth);

        $selectedRole = Role::find($request->role_id);
        $isSekolahRole = $selectedRole && $selectedRole->name === 'sekolah';
        $customerExistsRule = Rule::exists('customers', 'id');
        if (!$authIsSuperadmin && $auth?->penyedia_id) {
            $customerExistsRule->where('penyedia_id', $auth->penyedia_id);
        }

        $validator = Validator::make($request->all(), [
            'name'     => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'username')
                    ->ignore($user->id)
                    ->whereNull('deleted_at'),
            ],
            'email'    => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')
                    ->ignore($user->id)
                    ->whereNull('deleted_at'),
            ],
            // password opsional; hanya validasi kalau diisi
            'password' => ['nullable', 'string', 'min:8'],
            'role_id'  => ['required', 'integer', 'exists:roles,id'],
            'penyedia_id' => [$authRestrictsByPenyedia ? 'required' : 'nullable','integer','exists:penyedias,id'],
            'customer_id' => [$isSekolahRole ? 'required' : 'nullable', 'integer', $customerExistsRule],
        ], [
            'name.required'     => 'Nama wajib diisi',
            'email.required'    => 'Email wajib diisi',
            'email.email'       => 'Format email tidak valid',
            'email.unique'      => 'Email sudah digunakan',
            'password.min'      => 'Password minimal 8 karakter',
            'role_id.required'  => 'Role wajib dipilih',
            'role_id.exists'    => 'Role tidak ditemukan',
            'penyedia_id.required' => 'Penyedia wajib dipilih',
            'penyedia_id.integer' => 'Penyedia tidak valid',
            'penyedia_id.exists' => 'Penyedia tidak ditemukan',
            'customer_id.required' => 'Sekolah wajib dipilih untuk role sekolah',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)->withInput()
                ->with('error', 'Gagal mengupdate user. Periksa kembali input Anda.');
        }

        try {
            DB::beginTransaction();

            $payload = [
                'name'  => trim($request->name),
                'username'  => trim($request->username),
                'email' => trim($request->email),
            ];

            if ($request->filled('password')) {
                $payload['password'] = $request->password; // auto hashed via casts
            }

            // Update penyedia_id (superadmin only)
            $penyediaId = $authIsSuperadmin ? ($request->penyedia_id ?: null) : $user->penyedia_id;
            $role = Role::findOrFail($request->role_id);
            if (!$authIsSuperadmin && in_array($role->name, ['superadmin','Super Admin'])) {
                DB::rollBack();
                return redirect()->back()->withInput()->with('error', 'Anda tidak berwenang memilih role Super Admin.');
            }
            // Role dicek terhadap proyek akun yang diubah: role bawaan atau role proyek akun itu.
            if (! ProyekAktif::pakai($user->proyek_id ?: ProyekAktif::id(), fn () => RoleProyek::bolehDipilihId($role->id, $auth))) {
                DB::rollBack();
                return redirect()->back()->withInput()->with('error', self::PESAN_ROLE_PROYEK_LAIN);
            }

            if (! $user->proyek_id && ! in_array($role->name, ['superadmin', 'Super Admin'], true) && ProyekAktif::perluSaring()) {
                DB::rollBack();
                return redirect()->back()->withInput()->with('error', 'Akun ini tidak terhubung ke proyek mana pun, jadi hanya boleh berole superadmin '
                    . '(selain superadmin, akun tanpa proyek tidak bisa login). Untuk akun proyek, buat akun baru dari dalam proyeknya.');
            }

            $payload['penyedia_id'] = $penyediaId;
            $payload['customer_id'] = $role->name === 'sekolah' ? $request->customer_id : null;

            $user->update($payload);

            // Update role (non-superadmin tidak boleh assign Super Admin). Objek role, bukan nama.
            $user->syncRoles([$role]);
            MenuHelper::clearUserCache($user->id);

            DB::commit();

            return redirect()->route('users.index')
                ->with('success', 'User "' . $user->name . '" berhasil diupdate');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mengupdate user: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     * Return JSON untuk mendukung AJAX delete di index.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            $auth = auth()->user();
            $authId = $auth?->id;
            $authIsSuperadmin = $auth && ($auth->hasRole('superadmin') || $auth->hasRole('Super Admin'));

            $user = User::dalamProyekAktif()->with('roles')->findOrFail($id);
            $targetIsSuperadmin = $user->hasRole('superadmin') || $user->hasRole('Super Admin');

            // ❌ Cegah hapus diri sendiri
            if ($auth && (int) $authId === (int) $user->id) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak dapat menghapus akun Anda sendiri.'
                ], 422);
            }

            // ❌ Jika target superadmin dan yang menghapus BUKAN superadmin -> tolak
            if ($targetIsSuperadmin && !$authIsSuperadmin) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak berwenang menghapus user dengan role Super Admin.'
                ], 422);
            }

            // ✅ Pada titik ini:
            // - Target bukan superadmin, siapa pun yang punya permission boleh hapus
            // - ATAU target superadmin, dan yang menghapus juga superadmin (bukan dirinya sendiri)

            $name = $user->name;
            $user->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'User "' . $name . '" berhasil dihapus'
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus user',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
