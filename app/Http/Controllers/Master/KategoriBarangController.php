<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ImportExcel;
use App\Imports\Master\KategoriBarangImport;
use App\Models\KategoriBarang;
use App\Exports\GenericModelExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class KategoriBarangController extends Controller
{
    use ImportExcel;

    protected function kelasImport(): string
    {
        return KategoriBarangImport::class;
    }

    protected function ruteImport(): string
    {
        return 'kategori_barangs';
    }






    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.kategori_barangs')->only(['index', 'show']);
        $this->middleware('permission:create.kategori_barangs')->only(['create', 'store']);
        $this->middleware('permission:edit.kategori_barangs')->only(['edit', 'update']);
        $this->middleware('permission:delete.kategori_barangs')->only(['destroy', 'forceDelete', 'restore']);
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);


        $query = $this->applyPenyediaScope(KategoriBarang::query(), $request->user());



        // Search
        if ($request->has('search') && $request->search != '') {
            $query->search($request->search);
        }


        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $kategori_barangs = $query->paginate($perPage);



        return view('master.kategori_barang.index', compact('kategori_barangs'));
    }

    /**
     * Export daftar kategori_barang ke Excel.
     */
    public function export(Request $request)
    {
        $columns = ['nama_kategori_barang', 'deskripsi', 'created_at'];
        $headings = ['Nama KategoriBarang', 'Deskripsi', 'Dibuat Pada'];
        $export = new GenericModelExport(KategoriBarang::class, $request, $columns, $headings, 'kategori_barangs.xlsx');
        return Excel::download($export, 'kategori_barangs.xlsx');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {

        return view('master.kategori_barang.create');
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

            'nama_kategori_barang' => 'required|string|max:255',
            'deskripsi' => 'nullable|string|max:1000',
        ], [
            'nama_kategori_barang.required' => 'Nama kategori_barang wajib diisi',
            'deskripsi.max' => 'Alamat maksimal 1000 karakter',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal menambahkan kategori_barang. Periksa kembali data yang diinputkan.');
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

                'nama_kategori_barang' => $request->nama_kategori_barang,

                'deskripsi'      => $request->deskripsi,
            ];

            $kategori_barang = KategoriBarang::create($data);

            $kategori_barang->penyedia_id = $request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null);




            DB::commit();

            return redirect()->route('kategori_barangs.index')
                ->with('success', 'KategoriBarang "' . $kategori_barang->nama_kategori_barang . '" berhasil ditambahkan');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan kategori_barang: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $kategori_barang = KategoriBarang::with(['creator', 'updater', 'deleter'])->findOrFail($id);

            // Return view untuk web interface
            return view('master.kategori_barang.show', compact('kategori_barang'));
        } catch (\Exception $e) {
            return redirect()->route('kategori_barangs.index')
                ->with('error', 'KategoriBarang tidak ditemukan');
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(KategoriBarang $kategori_barang)
    {
        return view('master.kategori_barang.edit', compact('kategori_barang'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, KategoriBarang $kategori_barang)
    {
        // Empty string -> null
        foreach (['kode_kategori_barang', 'no_wa', 'deskripsi'] as $f) {
            if ($request->{$f} === '') {
                $request->merge([$f => null]);
            }
        }

        $validator = Validator::make($request->all(), [

            'nama_kategori_barang' => 'required|string|max:255',
            'deskripsi'      => 'nullable|string|max:1000',
        ], [
            'nama_kategori_barang.required' => 'Nama kategori_barang wajib diisi',
            'deskripsi.max'           => 'Alamat maksimal 1000 karakter',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal memperbarui kategori_barang. Periksa kembali data yang diinputkan.');
        }



        try {
            DB::beginTransaction();

            $payload = [
                'nama_kategori_barang' => $request->nama_kategori_barang,
                'deskripsi'      => $request->deskripsi,
            ];

            $kategori_barang->update($payload);

            DB::commit();

            return redirect()->route('kategori_barangs.index')
                ->with('success', 'KategoriBarang "' . $kategori_barang->nama_kategori_barang . '" berhasil diperbarui');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui kategori_barang: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            $kategori_barang = KategoriBarang::findOrFail($id);
            $namaKategoriBarang = $kategori_barang->nama_kategori_barang;
            $kategori_barang->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'KategoriBarang "' . $namaKategoriBarang . '" berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus kategori_barang',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get audit logs for specific kategori_barang.
     */
    public function audits(string $id)
    {
        try {
            $kategori_barang = KategoriBarang::findOrFail($id);
            $audits = $kategori_barang->audits()->with('user')->orderBy('created_at', 'desc')->get();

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

            $kategori_barang = KategoriBarang::withTrashed()->findOrFail($id);
            $kategori_barang->restore();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'KategoriBarang berhasil dipulihkan',
                'data' => $kategori_barang
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal memulihkan kategori_barang',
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

            $kategori_barang = KategoriBarang::withTrashed()->findOrFail($id);
            $kategori_barang->forceDelete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'KategoriBarang berhasil dihapus permanen'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus kategori_barang permanen',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
