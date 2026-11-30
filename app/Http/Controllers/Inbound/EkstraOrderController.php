<?php

namespace App\Http\Controllers\Inbound;

use App\Http\Controllers\Controller;
use App\Models\CustomerOrderBarang;
use App\Models\EkstraOrder;
use Illuminate\Http\Request;
use DB;

class EkstraOrderController extends Controller
{
    

    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 10);

        $query = $this->applyPenyediaScope(
                EkstraOrder::join('barangs', 'barangs.id', 'ekstra_orders.barang_id'),
                $request->user()
            )
            ->whereNull('ekstra_orders.parent_id')
            ->select(
                'ekstra_orders.id',
                'ekstra_orders.barang_id',
                'barangs.kode_barang',
                'barangs.nama_barang',
                'barangs.satuan',
                'ekstra_orders.qty_order',
                'ekstra_orders.qty_po',
                'ekstra_orders.qty_ekstra',
                DB::raw('(ekstra_orders.qty_order + ekstra_orders.qty_ekstra) as total'),

            );

        if ($request->filled('search')) {
            $s = trim($request->string('search'));
            $query->where(function ($q) use ($s) {
                $q->where('barangs.kode_barang', 'like', "%{$s}%")
                    ->orWhere('barangs.nama_barang', 'like', "%{$s}%");
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('ekstra_orders.created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('ekstra_orders.created_at', '<=', $request->date_to);
        }

        if ($request->filled('barang_id')) {
            $query->where('ekstra_orders.barang_id', $request->barang_id);
        }

        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $allowed = ['kode_barang', 'nama_barang', 'qty_order', 'qty_po', 'qty_ekstra', 'qty_total', 'created_at'];

        if (!in_array($sortBy, $allowed, true)) {
            $sortBy = 'created_at';
        }

        if ($sortBy === 'kode_barang' || $sortBy === 'nama_barang') {
            $query->orderBy('barangs.' . $sortBy, $sortOrder);
        } else {
            $query->orderBy('ekstra_orders.' . $sortBy, $sortOrder);
        }

        $ekstra_orders = $query->paginate($perPage)->withQueryString();

        return view('inbound.ekstra_orders.index', compact('ekstra_orders'));
    }

    public function update(Request $request, $id)
    {
        try {
            // Validasi
            $request->validate([
                'qty_ekstra' => 'required|integer|min:0'
            ]);

            $ekstraOrder = $this->applyPenyediaScope(EkstraOrder::query(), $request->user())->findOrFail($id);

            // Update qty_ekstra
            $ekstraOrder->qty_ekstra = $request->qty_ekstra;

            // Hitung ulang qty_total = qty_order + qty_po + qty_ekstra
            $ekstraOrder->qty_total = $ekstraOrder->qty_order + $ekstraOrder->qty_po + $request->qty_ekstra;

            // Update audit
            $ekstraOrder->last_updated_by = auth()->id();
            $ekstraOrder->save();

            // Jika request AJAX, return JSON
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Qty Ekstra berhasil diupdate',
                    'qty_ekstra' => $ekstraOrder->qty_ekstra,
                    'qty_total' => $ekstraOrder->qty_total
                ]);
            }

            // Jika bukan AJAX, redirect dengan flash message
            return redirect()->route('ekstra_orders.index')
                ->with('success', 'Qty Ekstra berhasil diupdate');
        } catch (\Throwable $th) {
            // Jika request AJAX, return JSON error
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $th->getMessage()
                ], 422);
            }

            // Jika bukan AJAX, redirect dengan error
            return redirect()->back()
                ->with('error', $th->getMessage())
                ->withInput();
        }
    }
}
