<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\StokBarang;
use App\Models\Barang;
use App\Models\BarangVarian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class StokBarangController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        // Optional: add permission gates if needed later
    }

    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 10);

        $query = StokBarang::query()->with(['barang:id,kode_barang,nama_barang,satuan', 'varianBarang:id,barang_id,nama_varian,barcode_varian']);

        if ($s = trim((string)$request->get('search', ''))) {
            $query->where(function ($q) use ($s) {
                $q->whereHas('barang', fn($b) => $b->where('nama_barang', 'like', "%{$s}%")->orWhere('kode_barang', 'like', "%{$s}%"))
                  ->orWhereHas('varianBarang', fn($v) => $v->where('nama_varian', 'like', "%{$s}%")->orWhere('barcode_varian', 'like', "%{$s}%"));
            });
        }

        if ($refModel = $request->get('ref_model')) {
            $query->where('ref_model', $refModel);
        }
        if ($refId = $request->get('ref_id')) {
            $query->where('ref_id', $refId);
        }

        $query->orderByDesc('id');
        $items = $query->paginate($perPage)->withQueryString();

        // For now return JSON (can be adjusted to Blade view if needed)
        return response()->json([
            'success' => true,
            'data'    => $items,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'barang_id'        => 'required|exists:barangs,id',
            'barang_varian_id' => 'nullable|exists:barang_varians,id',
            'gudang_id'        => 'required|exists:gudangs,id',
            'qty'              => 'required|integer',
            'satuan'           => 'nullable|string|max:50',
            'keterangan'       => 'nullable|string',
            'ref_model'        => 'nullable|string|max:191', // e.g., App\\Models\\ReceivingBarang
            'ref_id'           => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $payload = $validator->validated();

        $stok = new StokBarang($payload);
        $stok->created_by = Auth::id();
        $stok->last_updated_by = Auth::id();
        $stok->save();

        return response()->json([
            'success' => true,
            'message' => 'Stok barang berhasil ditambahkan',
            'data'    => $stok->load(['barang', 'varianBarang'])
        ]);
    }

    public function show(string $id)
    {
        $stok = StokBarang::with(['barang', 'varianBarang'])->findOrFail($id);
        return response()->json([
            'success' => true,
            'data'    => $stok,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $stok = StokBarang::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'barang_id'        => 'sometimes|exists:barangs,id',
            'barang_varian_id' => 'nullable|exists:barang_varians,id',
            'gudang_id'        => 'sometimes|exists:gudangs,id',
            'qty'              => 'sometimes|integer',
            'satuan'           => 'nullable|string|max:50',
            'keterangan'       => 'nullable|string',
            'ref_model'        => 'nullable|string|max:191',
            'ref_id'           => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $stok->fill($validator->validated());
        $stok->last_updated_by = Auth::id();
        $stok->save();

        return response()->json([
            'success' => true,
            'message' => 'Stok barang berhasil diperbarui',
            'data'    => $stok->load(['barang', 'varianBarang'])
        ]);
    }

    public function destroy(string $id)
    {
        $stok = StokBarang::findOrFail($id);
        $stok->deleted_by = Auth::id();
        $stok->save();
        $stok->delete();

        return response()->json([
            'success' => true,
            'message' => 'Stok barang berhasil dihapus'
        ]);
    }
}
