<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ImportExcel;
use App\Imports\Master\KotaImport;
use App\Models\Kota;
use App\Models\Provinsi;
use App\Exports\GenericModelExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class KotaController extends Controller
{
    use ImportExcel;

    protected function kelasImport(): string
    {
        return KotaImport::class;
    }

    protected function ruteImport(): string
    {
        return 'kotas';
    }

    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.kotas')->only(['index', 'show']);
        $this->middleware('permission:create.kotas')->only(['create', 'store']);
        $this->middleware('permission:edit.kotas')->only(['edit', 'update']);
        $this->middleware('permission:delete.kotas')->only(['destroy', 'forceDelete', 'restore']);
    }

    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);

        $query = Kota::query();

        if ($request->has('search') && $request->search !== '') {
            $query->search($request->search);
        }

        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $kotas = $query->paginate($perPage);

        return view('master.kota.index', compact('kotas'));
    }

    /**
     * Export daftar kota ke Excel.
     */
    public function export(Request $request)
    {
        $columns = ['kode_kota','nama_kota','created_at'];
        $headings = ['Kode Kota','Nama Kota','Dibuat Pada'];
        $export = new GenericModelExport(Kota::class, $request, $columns, $headings, 'kotas.xlsx');
        return Excel::download($export, 'kotas.xlsx');
    }

    public function create()
    {
        return view('master.kota.create');
    }

    public function store(Request $request)
    {
        if ($request->kode_kota === '') {
            $request->merge(['kode_kota' => null]);
        }

        $validator = Validator::make($request->all(), [
            'kode_kota' => ['nullable', 'string', 'max:255'],
            'nama_kota' => ['required', 'string', 'max:255'],
        ], [
            'nama_kota.required' => 'Nama kota wajib diisi',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal menambahkan kota. Periksa kembali data yang diinputkan.');
        }

        try {
            DB::beginTransaction();

            $kota = Kota::create([
                'kode_kota' => $request->kode_kota,
                'nama_kota' => $request->nama_kota,
            ]);

            DB::commit();
            return redirect()->route('kotas.index')
                ->with('success', 'Kota "' . $kota->nama_kota . '" berhasil ditambahkan');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan kota: ' . $e->getMessage());
        }
    }

    public function show(string $id)
    {
        try {
            $kota = Kota::with(['creator', 'updater', 'deleter'])->findOrFail($id);
            return view('master.kota.show', compact('kota'));
        } catch (\Exception $e) {
            return redirect()->route('kotas.index')->with('error', 'Kota tidak ditemukan');
        }
    }

    public function edit(Kota $kota)
    {
        return view('master.kota.edit', compact('kota'));
    }

    public function update(Request $request, Kota $kota)
    {
        foreach (['kode_kota'] as $f) {
            if ($request->{$f} === '') {
                $request->merge([$f => null]);
            }
        }

        $validator = Validator::make($request->all(), [
            'kode_kota' => ['nullable', 'string', 'max:255'],
            'nama_kota' => ['required', 'string', 'max:255'],
        ], [
            'nama_kota.required' => 'Nama kota wajib diisi',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal memperbarui kota. Periksa kembali data yang diinputkan.');
        }

        try {
            DB::beginTransaction();

            $kota->update([
                'kode_kota' => $request->kode_kota,
                'nama_kota' => $request->nama_kota,
            ]);

            DB::commit();
            return redirect()->route('kotas.index')
                ->with('success', 'Kota "' . $kota->nama_kota . '" berhasil diperbarui');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui kota: ' . $e->getMessage());
        }
    }

    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();
            $kota = Kota::findOrFail($id);
            $nama = $kota->nama_kota;
            $kota->delete();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Kota "' . $nama . '" berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus kota',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * AJAX: Get kotas filtered by provinsi code prefix.
     */
    public function ajaxByProvinsi(Request $request)
    {
        $kodePropinsi = null;

        if ($request->filled('provinsi_id')) {
            $provinsi = Provinsi::find($request->get('provinsi_id'));
            $kodePropinsi = $provinsi?->kode_propinsi;
        } elseif ($request->filled('kode_propinsi')) {
            $kodePropinsi = trim((string) $request->get('kode_propinsi'));
        }

        if (!$kodePropinsi) {
            return response()->json([
                'success' => true,
                'data' => [],
            ]);
        }

        $items = Kota::query()
            ->where('kode_kota', 'like', $kodePropinsi . '.%')
            ->orderBy('nama_kota')
            ->get(['id', 'nama_kota', 'kode_kota']);

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }
}
