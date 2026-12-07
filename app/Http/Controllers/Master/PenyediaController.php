<?php

namespace App\Http\Controllers\Master;


use Illuminate\Support\Facades\Artisan;

use App\Http\Controllers\Controller;
use App\Models\Penyedia;
use App\Models\Task;
use App\Models\User;
use App\Exports\GenericModelExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PenyediaController extends Controller
{

    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.penyedias')->only(['index', 'show']);
        $this->middleware('permission:create.penyedias')->only(['create', 'store']);
        $this->middleware('permission:edit.penyedias')->only(['edit', 'update']);
        $this->middleware('permission:delete.penyedias')->only(['destroy', 'forceDelete', 'restore']);
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        if ($user && $user->penyedia_id) {
            return redirect('/')
                ->with('error', 'Anda Tidak berhak.');
        }


        $perPage = $request->get('per_page', 10);

        $query = Penyedia::query();

        // Search
        if ($request->has('search') && $request->search != '') {
            $query->search($request->search);
        }


        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $penyedias = $query->paginate($perPage);



        return view('master.penyedia.index', compact('penyedias'));
    }

    /**
     * Export daftar penyedia ke Excel.
     */
    public function export(Request $request)
    {

        $user = auth()->user();
        if ($user && $user->penyedia_id) {
            return redirect('/')
                ->with('error', 'Anda Tidak berhak.');
        }


        $columns = ['nama_penyedia', 'deskripsi', 'created_at'];
        $headings = ['Nama Penyedia', 'Deskripsi', 'Dibuat Pada'];
        $export = new GenericModelExport(Penyedia::class, $request, $columns, $headings, 'penyedias.xlsx');
        return Excel::download($export, 'penyedias.xlsx');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {

        $user = auth()->user();
        if ($user && $user->penyedia_id) {
            return redirect('/')
                ->with('error', 'Anda Tidak berhak.');
        }


        $tasks = Task::whereNot('name','penyedias')->with('permissions')->orderBy('name')->get();
        return view('master.penyedia.create', compact('tasks'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

        $user = auth()->user();
        if ($user && $user->penyedia_id) {
            return redirect('/')
                ->with('error', 'Anda Tidak berhak.');
        }


        // Samakan gaya: empty string -> null

        if ($request->deskripsi === '') {
            $request->merge(['deskripsi' => null]);
        }

        $permissions = $request->input('permissions', []);
        if (!is_array($permissions)) $permissions = [];

        $validator = Validator::make($request->all(), [
            'nama_penyedia'   => ['required', 'string', 'max:255'],
            'jenis'           => ['required', 'in:penyedia,pengawas'],
            'deskripsi'       => ['nullable', 'string', 'max:1000'],

            // Owner account (wajib)
            'owner_name'      => ['required', 'string', 'max:255'],
            'owner_username'  => [
                'required',
                'string',
                'max:255',
                Rule::unique('users', 'username')->whereNull('deleted_at'),
            ],
            'owner_email'     => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->whereNull('deleted_at'),
            ],
            'owner_password'  => ['required', 'string', 'min:8'],

            'permissions'     => ['array'],
            'permissions.*'   => ['string', 'exists:permissions,name'],
        ], [
            'nama_penyedia.required' => 'Nama penyedia wajib diisi',
            'deskripsi.max'          => 'Alamat maksimal 1000 karakter',
            'jenis.required'         => 'Jenis wajib dipilih',
            'jenis.in'               => 'Jenis tidak valid',
            'owner_name.required'    => 'Nama owner wajib diisi',
            'owner_username.required' => 'Username owner wajib diisi',
            'owner_username.unique'  => 'Username owner sudah digunakan',
            'owner_email.required'   => 'Email owner wajib diisi',
            'owner_email.email'      => 'Format email owner tidak valid',
            'owner_email.unique'     => 'Email owner sudah digunakan',
            'owner_password.required' => 'Password owner wajib diisi',
            'owner_password.min'     => 'Password owner minimal 8 karakter',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal menambahkan penyedia. Periksa kembali data yang diinputkan.');
        }

        // Normalisasi nomor WA ke format 62
        $normalizeWA = function (?string $raw) {
            if (!$raw) return null;
            $s = preg_replace('/[^0-9+]/', '', $raw); // keep digits and +
            if (strlen($s) === 0) return null;
            if ($s[0] === '+') $s = substr($s, 1);
            if (strpos($s, '0') === 0) {           // 08xxx -> 628xxx
                $s = '62' . substr($s, 1);
            } elseif (strpos($s, '62') !== 0) {    // jika bukan 62 atau 0 diawali, jadikan 62 + nomor
                $s = '62' . $s;
            }
            return $s;
        };

        try {
            DB::beginTransaction();

            $penyedia = Penyedia::create([
                'nama_penyedia' => $request->nama_penyedia,
                'jenis'         => $request->jenis,
                'deskripsi'     => $request->deskripsi,
            ]);

            // Create owner user for this penyedia
            $owner = User::create([
                'name'        => trim($request->owner_name),
                'username'    => trim($request->owner_username),
                'email'       => trim($request->owner_email),
                'password'    => $request->owner_password, // hashed via casts in model
                'penyedia_id' => $penyedia->id,
            ]);

            // Create a dedicated owner role for this penyedia and attach selected permissions
            // Role owner ikut proyek penyedianya, supaya tidak muncul di proyek lain.
            $roleName = 'owner_penyedia_' . $penyedia->id;
            $role = Role::firstOrCreate([
                'name'       => $roleName,
                'guard_name' => 'web',
            ], [
                'proyek_id'  => $penyedia->proyek_id,
            ]);
            if (!empty($permissions)) {
                $role->syncPermissions($permissions);
            }
            // Assign role to owner (objek role, bukan nama)
            $owner->syncRoles([$role]);

            // Link owner back to penyedia
            $penyedia->update(['owner_user_id' => $owner->id]);
             DB::commit();

            // Clear cached permissions
            cache()->forget('spatie.permission.cache');
            app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            Artisan::call('permission:cache-reset');
Artisan::call('cache:clear');

           

            return redirect()->route('penyedias.index')
                ->with('success', 'Penyedia "' . $penyedia->nama_penyedia . '" dan akun owner berhasil dibuat');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan penyedia: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {

        $user = auth()->user();
        if ($user && $user->penyedia_id) {
            return redirect('/')
                ->with('error', 'Anda Tidak berhak.');
        }


        try {
            $penyedia = Penyedia::with(['creator', 'updater', 'deleter'])->findOrFail($id);

            // Return view untuk web interface
            return view('master.penyedia.show', compact('penyedia'));
        } catch (\Exception $e) {
            return redirect()->route('penyedias.index')
                ->with('error', 'Penyedia tidak ditemukan');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Penyedia $penyedia)
    {

        $user = auth()->user();
        if ($user && $user->penyedia_id) {
            return redirect('/')
                ->with('error', 'Anda Tidak berhak.');
        }


        $tasks = Task::whereNot('name','penyedias')->with('permissions')->orderBy('name')->get();



        return view('master.penyedia.edit', compact('penyedia', 'tasks'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Penyedia $penyedia)
    {
        $user = auth()->user();
        if ($user && $user->penyedia_id) {
            return redirect('/')
                ->with('error', 'Anda Tidak berhak.');
        }

        // Samakan gaya: empty string -> null
        if ($request->deskripsi === '') {
            $request->merge(['deskripsi' => null]);
        }

        $permissions = $request->input('permissions', []);
        if (!is_array($permissions)) $permissions = [];

        $validator = Validator::make($request->all(), [
            'nama_penyedia'   => ['required', 'string', 'max:255'],
            'jenis'           => ['required', 'in:penyedia,pengawas'],
            'deskripsi'       => ['nullable', 'string', 'max:1000'],
            'permissions'     => ['array'],
            'permissions.*'   => ['string', 'exists:permissions,name'],
        ], [
            'nama_penyedia.required' => 'Nama penyedia wajib diisi',
            'nama_penyedia.max'      => 'Nama penyedia maksimal 255 karakter',
            'deskripsi.max'          => 'Alamat maksimal 1000 karakter',
            'jenis.required'         => 'Jenis wajib dipilih',
            'jenis.in'               => 'Jenis tidak valid',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal mengupdate penyedia. Periksa kembali data yang diinputkan.');
        }

        try {
            DB::beginTransaction();

            // Update data penyedia
            $penyedia->update([
                'nama_penyedia' => $request->nama_penyedia,
                'jenis'         => $request->jenis,
                'deskripsi'     => $request->deskripsi,
            ]);

            // Update permissions untuk role owner penyedia
            $roleName = 'owner_penyedia_' . $penyedia->id;
            $role = Role::where('name', $roleName)->first();

            if ($role) {
                // Sync permissions ke role
                if (!empty($permissions)) {
                    $role->syncPermissions($permissions);
                } else {
                    // Jika tidak ada permissions dipilih, hapus semua
                    $role->syncPermissions([]);
                }
            } else {
                // Jika role belum ada (kemungkinan data lama), buat role baru di proyek penyedianya
                $role = Role::firstOrCreate([
                    'name'       => $roleName,
                    'guard_name' => 'web',
                ], [
                    'proyek_id'  => $penyedia->proyek_id,
                ]);

                if (!empty($permissions)) {
                    $role->syncPermissions($permissions);
                }

                // Pastikan owner punya role ini
                if ($penyedia->owner) {
                    $penyedia->owner->syncRoles([$role]);
                }
            }

             DB::commit();
            // Clear cached permissions
            cache()->forget('spatie.permission.cache');
            app()->make(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            Artisan::call('permission:cache-reset');
Artisan::call('cache:clear');

           

            return redirect()->route('penyedias.index')
                ->with('success', 'Penyedia "' . $penyedia->nama_penyedia . '" berhasil diupdate');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mengupdate penyedia: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {

        $user = auth()->user();
        if ($user && $user->penyedia_id) {
            return redirect('/')
                ->with('error', 'Anda Tidak berhak.');
        }


        try {
            DB::beginTransaction();

            $penyedia = Penyedia::findOrFail($id);
            $namaPenyedia = $penyedia->nama_penyedia;
            $penyedia->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Penyedia "' . $namaPenyedia . '" berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus penyedia',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get audit logs for specific penyedia.
     */
    public function audits(string $id)
    {
        try {
            $penyedia = Penyedia::findOrFail($id);
            $audits = $penyedia->audits()->with('user')->orderBy('created_at', 'desc')->get();

            return response()->json([
                'success' => true,
                'message' => 'Audit log berhasil diambil',
                'data' => $audits
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil audit log',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Restore soft deleted resource.
     */
    public function restore(string $id)
    {
        try {
            DB::beginTransaction();

            $penyedia = Penyedia::withTrashed()->findOrFail($id);
            $penyedia->restore();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Penyedia berhasil dipulihkan',
                'data' => $penyedia
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal memulihkan penyedia',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Force delete (permanent delete).
     */
    public function forceDelete(string $id)
    {
        try {
            DB::beginTransaction();

            $penyedia = Penyedia::withTrashed()->findOrFail($id);
            $penyedia->forceDelete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Penyedia berhasil dihapus permanen'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus penyedia permanen',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
