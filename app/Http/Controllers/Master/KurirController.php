<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ImportExcel;
use App\Imports\Master\KurirImport;
use App\Models\Kurir;
use App\Models\Ekspedisi;
use Illuminate\Http\Request;
use App\Exports\GenericModelExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Validation\Rule;

class KurirController extends Controller
{
    use ImportExcel;

    protected function kelasImport(): string
    {
        return KurirImport::class;
    }

    protected function ruteImport(): string
    {
        return 'kurirs';
    }






    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.kurirs')->only(['index', 'show']);
        $this->middleware('permission:create.kurirs')->only(['create', 'store']);
        $this->middleware('permission:edit.kurirs')->only(['edit', 'update', 'changePassword']);
        $this->middleware('permission:delete.kurirs')->only(['destroy', 'forceDelete', 'restore']);
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);

       


        $query = $this->applyPenyediaScope(Kurir::query(), $request->user());

        $query->with(['ekspedisi']);


        // Search
        if ($request->has('search') && $request->search != '') {
            $query->search($request->search);
        }


        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $kurirs = $query->paginate($perPage);



        return view('master.kurir.index', compact('kurirs'));
    }

    /**
     * Change password for the kurir's user (username = no_wa)
     */
    public function changePassword(Request $request, Kurir $kurir)
    {
        $validator = Validator::make($request->all(), [
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required' => 'Password wajib diisi',
            'password.min' => 'Password minimal 6 karakter',
            'password.confirmed' => 'Konfirmasi password tidak sama',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        try {
            DB::beginTransaction();

            $username = $kurir->no_wa;
            if (!$username) {
                throw new \RuntimeException('Kurir tidak memiliki nomor WA/username.');
            }

            $user = User::where('username', $username)->first();
            if (!$user) {
                throw new \RuntimeException('User untuk kurir tidak ditemukan.');
            }

            $user->update(['password' => $request->password]);

            DB::commit();
            return redirect()->back()->with('success', 'Password kurir berhasil diperbarui');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal mengganti password: ' . $e->getMessage());
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $ekspedisis = Ekspedisi::orderBy('nama_ekspedisi')->get(['id','nama_ekspedisi']);
        return view('master.kurir.create', compact('ekspedisis'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
    
        if ($request->alamat === '') {
            $request->merge(['alamat' => null]);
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

        $normalizedWa = $normalizeWA($request->no_wa);

        $validator = Validator::make($request->all(), [
            'ekspedisi_id' => ['required','exists:ekspedisis,id'],
            'nama_kurir' => 'required|string|max:255',
            'no_wa' => ['required', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            'password' => ['required', 'string', 'min:6'],
            'alamat' => 'nullable|string|max:1000',
        ], [
            'ekspedisi_id.required' => 'Ekspedisi wajib dipilih',
            'ekspedisi_id.exists' => 'Ekspedisi tidak valid',
            'nama_kurir.required' => 'Nama kurir wajib diisi',
            'no_wa.required' => 'Nomor WA wajib diisi',
            'no_wa.max' => 'Nomor WA maksimal 20 karakter',
            'no_wa.regex' => 'Nomor WA hanya boleh berisi angka atau tanda +',
            'password.required' => 'Password wajib diisi',
            'password.min' => 'Password minimal 6 karakter',
            'alamat.max' => 'Alamat maksimal 1000 karakter',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal menambahkan kurir. Periksa kembali data yang diinputkan.');
        }

        // Cek duplikasi berdasarkan nilai yang telah dinormalisasi
        if ($normalizedWa) {
            if (Kurir::where('no_wa', $normalizedWa)->exists()) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Nomor WA kurir sudah digunakan.');
            }
            if (User::where('username', $normalizedWa)->exists()) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Username (No WA) sudah digunakan oleh user lain.');
            }
        }

        try {
            DB::beginTransaction();

            $data = [
                'ekspedisi_id' => $request->ekspedisi_id,
                'nama_kurir' => $request->nama_kurir,
                'no_wa'       => $normalizedWa,
                'alamat'      => $request->alamat,
            ];

            $kurir = Kurir::create($data);

            // Create related user with role 'kurir'
            $username = $data['no_wa'];
            // pastikan role 'kurir' tersedia
            Role::findOrCreate('kurir', 'web');
            $user = User::create([
                'name' => $request->nama_kurir,
                'username' => $username,
                'email' => null,
                'password' => $request->password,
            ]);

             $kurir->update(['user_id'=>$user->id]);
            $user->assignRole('kurir');


            // $kurir->penyedia_id = $request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null);

             $kurir->update([
                'penyedia_id'=>$request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null)
            ]);




           

            DB::commit();

            return redirect()->route('kurirs.index')
                ->with('success', 'Kurir ' . $kurir->nama_kurir . ' berhasil ditambahkan');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan kurir: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $kurir = Kurir::with(['creator', 'updater', 'deleter', 'ekspedisi'])->findOrFail($id);

            // Return view untuk web interface
            return view('master.kurir.show', compact('kurir'));
        } catch (\Exception $e) {
            return redirect()->route('kurirs.index')
                ->with('error', 'Kurir tidak ditemukan');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Kurir $kurir)
    {
        $ekspedisis = Ekspedisi::orderBy('nama_ekspedisi')->get(['id','nama_ekspedisi']);
        return view('master.kurir.edit', compact('kurir','ekspedisis'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Kurir $kurir)
    {
        // Empty string -> null
        foreach (['no_wa', 'alamat'] as $f) {
            if ($request->{$f} === '') {
                $request->merge([$f => null]);
            }
        }

        $validator = Validator::make($request->all(), [
            'ekspedisi_id' => ['required','exists:ekspedisis,id'],
            'nama_kurir' => 'required|string|max:255',
            'no_wa'       => ['nullable', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            'alamat'      => 'nullable|string|max:1000',
        ], [
            'ekspedisi_id.required' => 'Ekspedisi wajib dipilih',
            'ekspedisi_id.exists' => 'Ekspedisi tidak valid',
            'nama_kurir.required' => 'Nama kurir wajib diisi',
            
            'no_wa.max'            => 'Nomor WA maksimal 20 karakter',
            'no_wa.regex'          => 'Nomor WA hanya boleh berisi angka atau tanda +',
            'alamat.max'           => 'Alamat maksimal 1000 karakter',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal memperbarui kurir. Periksa kembali data yang diinputkan.');
        }

        // Normalisasi nomor WA
        $normalizeWA = function (?string $raw) {
            if (!$raw) return null;
            $s = preg_replace('/[^0-9+]/', '', $raw);
            if ($s === '') return null;
            if ($s[0] === '+') $s = substr($s, 1);
            if (strpos($s, '0') === 0) {
                $s = '62' . substr($s, 1);
            } elseif (strpos($s, '62') !== 0) {
                $s = '62' . $s;
            }
            return $s;
        };
        $newNormalizedWa = $normalizeWA($request->no_wa);

        try {
            DB::beginTransaction();

            // Cek duplikasi (jika no_wa baru diisi)
            if ($newNormalizedWa) {
                $dupKurir = Kurir::where('no_wa', $newNormalizedWa)
                    ->where('id', '<>', $kurir->id)
                    ->exists();
                if ($dupKurir) {
                    throw new \RuntimeException('Nomor WA kurir sudah digunakan.');
                }

                // Cek user.username duplikat, kecuali milik user yang saat ini terkait (jika ada)
                $currentUser = User::where('username', $kurir->no_wa)->first();
                $dupUser = User::where('username', $newNormalizedWa)
                    ->when($currentUser, function ($q) use ($currentUser) {
                        $q->where('id', '<>', $currentUser->id);
                    })
                    ->exists();
                if ($dupUser) {
                    throw new \RuntimeException('Username (No WA) sudah digunakan oleh user lain.');
                }
            }

            $payload = [
                'ekspedisi_id' => $request->ekspedisi_id,
                'nama_kurir' => $request->nama_kurir,
                'no_wa'       => $newNormalizedWa,
                'alamat'      => $request->alamat,
            ];

            $kurir->update($payload);

            // Sinkronkan username user jika nomor WA berubah
            if ($newNormalizedWa && $newNormalizedWa !== $kurir->getOriginal('no_wa')) {
                $currentUser = User::where('username', $kurir->getOriginal('no_wa'))->first();
                if ($currentUser) {
                    $currentUser->update(['username' => $newNormalizedWa]);
                }
            }

            DB::commit();

            return redirect()->route('kurirs.index')
                ->with('success', 'Kurir "' . $kurir->nama_kurir . '" berhasil diperbarui');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui kurir: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            $kurir = Kurir::findOrFail($id);
            $namaKurir = $kurir->nama_kurir;
            $kurir->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Kurir ' . $namaKurir . ' berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus kurir',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get audit logs for specific kurir.
     */
    public function audits(string $id)
    {
        try {
            $kurir = Kurir::findOrFail($id);
            $audits = $kurir->audits()->with('user')->orderBy('created_at', 'desc')->get();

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

            $kurir = Kurir::withTrashed()->findOrFail($id);
            $kurir->restore();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Kurir berhasil dipulihkan',
                'data' => $kurir
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal memulihkan kurir',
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

            $kurir = Kurir::withTrashed()->findOrFail($id);
            $kurir->forceDelete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Kurir berhasil dihapus permanen'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus kurir permanen',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export daftar kurir ke Excel.
     */
    public function export(Request $request)
    {
        $columns = ['nama_kurir','no_wa','alamat'];
        $headings = ['Nama Kurir','Nomor WA','Alamat','Ekspedisi','Dibuat Pada'];
        $mapper = function ($row) {
            return [
                $row->nama_kurir,
                $row->no_wa,
                $row->alamat,
                optional($row->ekspedisi)->nama_ekspedisi,
                optional($row->created_at)?->format('Y-m-d H:i:s'),
            ];
        };
        $export = new GenericModelExport(Kurir::class, $request, $columns, $headings, 'kurirs.xlsx', $mapper, ['ekspedisi']);
        return Excel::download($export, 'kurirs.xlsx');
    }
}
