<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ImportExcel;
use App\Imports\Master\EkspedisiImport;
use App\Models\Ekspedisi;
use App\Exports\GenericModelExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class EkspedisiController extends Controller
{
    use ImportExcel;

    protected function kelasImport(): string
    {
        return EkspedisiImport::class;
    }

    protected function ruteImport(): string
    {
        return 'ekspedisis';
    }






    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.ekspedisis')->only(['index', 'show']);
        $this->middleware('permission:create.ekspedisis')->only(['create', 'store']);
        $this->middleware('permission:edit.ekspedisis')->only(['edit', 'update']);
        $this->middleware('permission:delete.ekspedisis')->only(['destroy', 'forceDelete', 'restore']);
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);


        $query = $this->applyPenyediaScope(Ekspedisi::query(), $request->user());



        // Search
        if ($request->has('search') && $request->search != '') {
            $query->search($request->search);
        }


        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $ekspedisis = $query->paginate($perPage);



        return view('master.ekspedisi.index', compact('ekspedisis'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {

        return view('master.ekspedisi.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Samakan gaya: empty string -> null
        if ($request->kode_ekspedisi === '') {
            $request->merge(['kode_ekspedisi' => null]);
        }
        if ($request->no_wa === '') {
            $request->merge(['no_wa' => null]);
        }
        if ($request->alamat === '') {
            $request->merge(['alamat' => null]);
        }

        $validator = Validator::make($request->all(), [
            'kode_ekspedisi' => [
                'nullable',
                'string',
                'max:255',
                function ($attribute, $value, $fail) {
                    if ($value !== null) {
                        $exists = Ekspedisi::withTrashed()
                            ->where('kode_ekspedisi', $value)
                            ->whereNull('deleted_at') // hanya cek yang belum di-soft delete
                            ->exists();
                        if ($exists) {
                            $fail('Kode ekspedisi sudah digunakan');
                        }
                    }
                }
            ],
            'nama_ekspedisi' => 'required|string|max:255',
            'no_wa' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            'alamat' => 'nullable|string|max:1000',
        ], [
            'nama_ekspedisi.required' => 'Nama ekspedisi wajib diisi',
            'kode_ekspedisi.max' => 'Kode ekspedisi maksimal 255 karakter',
            'no_wa.max' => 'Nomor WA maksimal 20 karakter',
            'no_wa.regex' => 'Nomor WA hanya boleh berisi angka atau tanda +',
            'alamat.max' => 'Alamat maksimal 1000 karakter',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal menambahkan ekspedisi. Periksa kembali data yang diinputkan.');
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

            $data = [
                'kode_ekspedisi' => $request->kode_ekspedisi,
                'nama_ekspedisi' => $request->nama_ekspedisi,
                'no_wa'       => $normalizeWA($request->no_wa),
                'alamat'      => $request->alamat,
            ];

            $ekspedisi = Ekspedisi::create($data);


            // $ekspedisi->penyedia_id = $request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null);

            $ekspedisi->update([
                'penyedia_id'=>$request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null)
            ]);


            DB::commit();

            return redirect()->route('ekspedisis.index')
                ->with('success', 'Ekspedisi ' . $ekspedisi->nama_ekspedisi . ' berhasil ditambahkan');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan ekspedisi: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $ekspedisi = Ekspedisi::with(['creator', 'updater', 'deleter'])->findOrFail($id);

            // Return view untuk web interface
            return view('master.ekspedisi.show', compact('ekspedisi'));
        } catch (\Exception $e) {
            return redirect()->route('ekspedisis.index')
                ->with('error', 'Ekspedisi tidak ditemukan');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Ekspedisi $ekspedisi)
    {
        return view('master.ekspedisi.edit', compact('ekspedisi'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Ekspedisi $ekspedisi)
    {
        // Empty string -> null
        foreach (['kode_ekspedisi', 'no_wa', 'alamat'] as $f) {
            if ($request->{$f} === '') {
                $request->merge([$f => null]);
            }
        }

        $validator = Validator::make($request->all(), [
            'kode_ekspedisi' => [
                'nullable',
                'string',
                'max:255',
                function ($attribute, $value, $fail) use ($ekspedisi) {
                    if ($value !== null) {
                        $exists = Ekspedisi::withTrashed()
                            ->where('kode_ekspedisi', $value)
                            ->whereNull('deleted_at')
                            ->where('id', '!=', $ekspedisi->id)
                            ->exists();
                        if ($exists) {
                            $fail('Kode ekspedisi sudah digunakan');
                        }
                    }
                }
            ],
            'nama_ekspedisi' => 'required|string|max:255',
            'no_wa'       => ['nullable', 'string', 'max:20', 'regex:/^[0-9+]+$/'],
            'alamat'      => 'nullable|string|max:1000',
        ], [
            'nama_ekspedisi.required' => 'Nama ekspedisi wajib diisi',
            'kode_ekspedisi.max'      => 'Kode ekspedisi maksimal 255 karakter',
            'no_wa.max'            => 'Nomor WA maksimal 20 karakter',
            'no_wa.regex'          => 'Nomor WA hanya boleh berisi angka atau tanda +',
            'alamat.max'           => 'Alamat maksimal 1000 karakter',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal memperbarui ekspedisi. Periksa kembali data yang diinputkan.');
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

        try {
            DB::beginTransaction();

            $payload = [
                'kode_ekspedisi' => $request->kode_ekspedisi,
                'nama_ekspedisi' => $request->nama_ekspedisi,
                'no_wa'       => $normalizeWA($request->no_wa),
                'alamat'      => $request->alamat,
            ];

            $ekspedisi->update($payload);

            DB::commit();

            return redirect()->route('ekspedisis.index')
                ->with('success', 'Ekspedisi "' . $ekspedisi->nama_ekspedisi . '" berhasil diperbarui');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui ekspedisi: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            $ekspedisi = Ekspedisi::findOrFail($id);
            $namaEkspedisi = $ekspedisi->nama_ekspedisi;
            $ekspedisi->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Ekspedisi ' . $namaEkspedisi . ' berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus ekspedisi',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get audit logs for specific ekspedisi.
     */
    public function audits(string $id)
    {
        try {
            $ekspedisi = Ekspedisi::findOrFail($id);
            $audits = $ekspedisi->audits()->with('user')->orderBy('created_at', 'desc')->get();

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

            $ekspedisi = Ekspedisi::withTrashed()->findOrFail($id);
            $ekspedisi->restore();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Ekspedisi berhasil dipulihkan',
                'data' => $ekspedisi
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal memulihkan ekspedisi',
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

            $ekspedisi = Ekspedisi::withTrashed()->findOrFail($id);
            $ekspedisi->forceDelete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Ekspedisi berhasil dihapus permanen'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus ekspedisi permanen',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export daftar ekspedisi ke Excel.
     */
    public function export(Request $request)
    {
        $columns = ['kode_ekspedisi', 'nama_ekspedisi', 'no_wa', 'alamat', 'created_at'];
        $headings = ['Kode Ekspedisi', 'Nama Ekspedisi', 'Nomor WA', 'Alamat', 'Dibuat Pada'];
        $export = new GenericModelExport(Ekspedisi::class, $request, $columns, $headings, 'ekspedisis.xlsx');
        return Excel::download($export, 'ekspedisis.xlsx');
    }
}
