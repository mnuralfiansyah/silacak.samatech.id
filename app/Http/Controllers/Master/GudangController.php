<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ImportExcel;
use App\Imports\Master\GudangImport;
use App\Models\Gudang;
use App\Exports\GenericModelExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class GudangController extends Controller
{
    use ImportExcel;

    protected function kelasImport(): string
    {
        return GudangImport::class;
    }

    protected function ruteImport(): string
    {
        return 'gudangs';
    }





    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.gudangs')->only(['index', 'show']);
        $this->middleware('permission:create.gudangs')->only(['create', 'store']);
        $this->middleware('permission:edit.gudangs')->only(['edit', 'update']);
        $this->middleware('permission:delete.gudangs')->only(['destroy', 'forceDelete', 'restore']);
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);

        $query = $this->applyPenyediaScope(Gudang::query(), $request->user());


        // Search
        if ($request->has('search') && $request->search != '') {
            $query->search($request->search);
        }


        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $gudangs = $query->paginate($perPage);



        return view('master.gudang.index', compact('gudangs'));
    }

    /**
     * Export daftar gudang ke Excel.
     */
    public function export(Request $request)
    {
        $columns = ['nama_gudang', 'deskripsi', 'created_at'];
        $headings = ['Nama Gudang', 'Deskripsi', 'Dibuat Pada'];
        $export = new GenericModelExport(Gudang::class, $request, $columns, $headings, 'gudangs.xlsx');
        return Excel::download($export, 'gudangs.xlsx');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {

        return view('master.gudang.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Samakan gaya: empty string -> null

        if ($request->deskripsi === '') {
            $request->merge(['deskripsi' => null]);
        }

        $validator = Validator::make($request->all(), [

            'nama_gudang' => 'required|string|max:255',
            'deskripsi' => 'nullable|string|max:1000',
        ], [
            'nama_gudang.required' => 'Nama gudang wajib diisi',
            'deskripsi.max' => 'Alamat maksimal 1000 karakter',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal menambahkan gudang. Periksa kembali data yang diinputkan.');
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

                'nama_gudang' => $request->nama_gudang,

                'deskripsi'      => $request->deskripsi,
            ];

            $gudang = Gudang::create($data);


            // $gudang->penyedia_id = $request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null);
            $gudang->update([
                'penyedia_id' => $request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null)
            ]);


            DB::commit();

            return redirect()->route('gudangs.index')
                ->with('success', 'Gudang "' . $gudang->nama_gudang . '" berhasil ditambahkan');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan gudang: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $gudang = Gudang::with(['creator', 'updater', 'deleter'])->findOrFail($id);

            // Return view untuk web interface
            return view('master.gudang.show', compact('gudang'));
        } catch (\Exception $e) {
            return redirect()->route('gudangs.index')
                ->with('error', 'Gudang tidak ditemukan');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Gudang $gudang)
    {
        return view('master.gudang.edit', compact('gudang'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Gudang $gudang)
    {
        // Empty string -> null
        foreach (['kode_gudang', 'no_wa', 'deskripsi'] as $f) {
            if ($request->{$f} === '') {
                $request->merge([$f => null]);
            }
        }

        $validator = Validator::make($request->all(), [

            'nama_gudang' => 'required|string|max:255',
            'deskripsi'      => 'nullable|string|max:1000',
        ], [
            'nama_gudang.required' => 'Nama gudang wajib diisi',
            'deskripsi.max'           => 'Alamat maksimal 1000 karakter',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal memperbarui gudang. Periksa kembali data yang diinputkan.');
        }



        try {
            DB::beginTransaction();

            $payload = [
                'nama_gudang' => $request->nama_gudang,
                'deskripsi'      => $request->deskripsi,
            ];

            $gudang->update($payload);

            DB::commit();

            return redirect()->route('gudangs.index')
                ->with('success', 'Gudang "' . $gudang->nama_gudang . '" berhasil diperbarui');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui gudang: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            $gudang = Gudang::findOrFail($id);
            $namaGudang = $gudang->nama_gudang;
            $gudang->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Gudang "' . $namaGudang . '" berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus gudang',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get audit logs for specific gudang.
     */
    public function audits(string $id)
    {
        try {
            $gudang = Gudang::findOrFail($id);
            $audits = $gudang->audits()->with('user')->orderBy('created_at', 'desc')->get();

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

            $gudang = Gudang::withTrashed()->findOrFail($id);
            $gudang->restore();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Gudang berhasil dipulihkan',
                'data' => $gudang
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal memulihkan gudang',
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

            $gudang = Gudang::withTrashed()->findOrFail($id);
            $gudang->forceDelete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Gudang berhasil dihapus permanen'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus gudang permanen',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
