<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ImportExcel;
use App\Imports\Master\KecamatanImport;
use App\Models\Kecamatan;
use App\Models\Kota;
use App\Exports\GenericModelExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class KecamatanController extends Controller
{
    use ImportExcel;

    protected function kelasImport(): string
    {
        return KecamatanImport::class;
    }

    protected function ruteImport(): string
    {
        return 'kecamatans';
    }

    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.kecamatans')->only(['index', 'show']);
        $this->middleware('permission:create.kecamatans')->only(['create', 'store']);
        $this->middleware('permission:edit.kecamatans')->only(['edit', 'update']);
        $this->middleware('permission:delete.kecamatans')->only(['destroy', 'forceDelete', 'restore']);
    }

    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 10);

        $query = Kecamatan::query()
            ->leftJoin('kotas', DB::raw("SUBSTRING_INDEX(kecamatans.kode_kecamatan, '.', 2)"), '=', 'kotas.kode_kota')
            ->select('kecamatans.*', 'kotas.nama_kota');

        if ($request->has('search') && $request->search !== '') {
            $query->search($request->search);
        }

        // Filter by kode_kota pattern (e.g., 64 -> 64.% , 64.02 -> 64.02.% )
        if ($request->filled('kode_kota')) {
            $prefix = rtrim($request->get('kode_kota'));
            $query->where('kecamatans.kode_kecamatan', 'like', $prefix . '.%');
        }

        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        // Allow sorting by joined column nama_kota
        if (!in_array($sortBy, ['created_at', 'nama_kecamatan', 'kode_kecamatan', 'nama_kota'])) {
            $sortBy = 'created_at';
        }
        $query->orderBy($sortBy, $sortOrder);

        $kecamatans = $query->paginate($perPage);

        return view('master.kecamatan.index', compact('kecamatans'));
    }

    /**
     * Export daftar kecamatan ke Excel.
     */
    public function export(Request $request)
    {
        // Karena index pakai join agar ada nama_kota, eager load tidak cukup.
        $headings = ['Kode Kecamatan','Nama Kecamatan','Nama Kota','Dibuat Pada'];
        $queryCb = function () use ($request) {
            $q = Kecamatan::query()
                ->leftJoin('kotas', \DB::raw("SUBSTRING_INDEX(kecamatans.kode_kecamatan, '.', 2)"), '=', 'kotas.kode_kota')
                ->select('kecamatans.*', 'kotas.nama_kota');
            if ($request->filled('search')) {
                $q->search($request->get('search'));
            }
            if ($request->filled('kode_kota')) {
                $prefix = rtrim($request->get('kode_kota'));
                $q->where('kecamatans.kode_kecamatan', 'like', $prefix . '.%');
            }
            return $q;
        };
        $export = new GenericModelExport(
            Kecamatan::class,
            $request,
            ['kode_kecamatan','nama_kecamatan','nama_kota','created_at'],
            $headings,
            'kecamatans.xlsx',
            function($row) {
                return [
                    $row->kode_kecamatan,
                    $row->nama_kecamatan,
                    data_get($row, 'nama_kota'),
                    optional($row->created_at)?->format('Y-m-d H:i:s'),
                ];
            },
            [],
            $queryCb
        );
        return Excel::download($export, 'kecamatans.xlsx');
    }

    public function create()
    {
        return view('master.kecamatan.create');
    }

    public function store(Request $request)
    {
        if ($request->kode_kecamatan === '') {
            $request->merge(['kode_kecamatan' => null]);
        }

        $validator = Validator::make($request->all(), [
            'kode_kecamatan' => ['nullable', 'string', 'max:255'],
            'nama_kecamatan' => ['required', 'string', 'max:255'],
        ], [
            'nama_kecamatan.required' => 'Nama kecamatan wajib diisi',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal menambahkan kecamatan. Periksa kembali data yang diinputkan.');
        }

        try {
            DB::beginTransaction();

            $kecamatan = Kecamatan::create([
                'kode_kecamatan' => $request->kode_kecamatan,
                'nama_kecamatan' => $request->nama_kecamatan,
            ]);

            DB::commit();
            return redirect()->route('kecamatans.index')
                ->with('success', 'Kecamatan "' . $kecamatan->nama_kecamatan . '" berhasil ditambahkan');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan kecamatan: ' . $e->getMessage());
        }
    }

    public function show(string $id)
    {
        try {
            $kecamatan = Kecamatan::with(['creator', 'updater', 'deleter'])->findOrFail($id);
            return view('master.kecamatan.show', compact('kecamatan'));
        } catch (\Exception $e) {
            return redirect()->route('kecamatans.index')->with('error', 'Kecamatan tidak ditemukan');
        }
    }

    public function edit(Kecamatan $kecamatan)
    {
        return view('master.kecamatan.edit', compact('kecamatan'));
    }

    public function update(Request $request, Kecamatan $kecamatan)
    {
        foreach (['kode_kecamatan'] as $f) {
            if ($request->{$f} === '') {
                $request->merge([$f => null]);
            }
        }

        $validator = Validator::make($request->all(), [
            'kode_kecamatan' => ['nullable', 'string', 'max:255'],
            'nama_kecamatan' => ['required', 'string', 'max:255'],
        ], [
            'nama_kecamatan.required' => 'Nama kecamatan wajib diisi',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal memperbarui kecamatan. Periksa kembali data yang diinputkan.');
        }

        try {
            DB::beginTransaction();

            $kecamatan->update([
                'kode_kecamatan' => $request->kode_kecamatan,
                'nama_kecamatan' => $request->nama_kecamatan,
            ]);

            DB::commit();
            return redirect()->route('kecamatans.index')
                ->with('success', 'Kecamatan "' . $kecamatan->nama_kecamatan . '" berhasil diperbarui');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal memperbarui kecamatan: ' . $e->getMessage());
        }
    }

    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();
            $kecamatan = Kecamatan::findOrFail($id);
            $nama = $kecamatan->nama_kecamatan;
            $kecamatan->delete();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Kecamatan "' . $nama . '" berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus kecamatan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * AJAX: Get kecamatans filtered by kota (by kota_id or kode_kota).
     */
    public function ajaxByKota(Request $request)
    {
        $kodeKota = null;

        if ($request->filled('kota_id')) {
            $kota = Kota::find($request->get('kota_id'));
            $kodeKota = $kota?->kode_kota;
        } elseif ($request->filled('kode_kota')) {
            $kodeKota = trim((string) $request->get('kode_kota'));
        }

        if (!$kodeKota) {
            return response()->json([
                'success' => true,
                'data' => []
            ]);
        }

        $items = Kecamatan::query()
            ->where('kode_kecamatan', 'like', $kodeKota . '.%')
            ->orderBy('nama_kecamatan')
            ->get(['id', 'nama_kecamatan', 'kode_kecamatan']);

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }
}
