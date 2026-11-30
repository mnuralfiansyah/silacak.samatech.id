<?php

namespace App\Http\Controllers\Reporting;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;

class PurchaseOrderReceivingReportController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.purchase_orders');
    }

    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 10);
        $sortBy = $request->get('sort_by', 'tanggal');
        $sortOrder = strtolower($request->get('sort_order', 'desc')) === 'asc' ? 'asc' : 'desc';

        $query = PurchaseOrder::query()
            ->with(['vendor:id,nama_vendor'])
            ->select('*')
            ->addSelect([
                // Ordered qty = sum parent rows
                'ordered_qty' => function ($q) {
                    $q->from('purchase_order_barangs as pob')
                        ->selectRaw('COALESCE(SUM(pob.qty),0)')
                        ->whereNull('pob.deleted_at')
                        ->whereNull('pob.parent_id')
                        ->whereColumn('pob.purchase_order_id', 'purchase_orders.id');
                },
                // Received qty = SUM over roots of COALESCE(SUM(children.qty), root.qty)
                'received_qty' => function ($q) {
                    $q->from('receivings as r')
                        ->selectRaw('COALESCE(SUM(
                            CASE WHEN EXISTS (
                                SELECT 1 FROM receiving_barangs ch WHERE ch.parent_id = rb.id AND ch.deleted_at IS NULL
                            ) THEN (
                                SELECT COALESCE(SUM(ch2.qty),0) FROM receiving_barangs ch2 WHERE ch2.parent_id = rb.id AND ch2.deleted_at IS NULL
                            ) ELSE COALESCE(rb.qty,0) END
                        ),0)')
                        ->join('receiving_barangs as rb', 'rb.receiving_id', '=', 'r.id')
                        ->whereNull('r.deleted_at')
                        ->whereNull('rb.deleted_at')
                        ->whereNull('rb.parent_id')
                        ->whereColumn('r.purchase_order_id', 'purchase_orders.id');
                },
            ]);

        // Filters
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('nomor', 'like', "%{$s}%")
                    ->orWhere('nama_vendor', 'like', "%{$s}%");
            });
        }
        if ($request->filled('tanggal_from')) $query->whereDate('tanggal', '>=', $request->tanggal_from);
        if ($request->filled('tanggal_to')) $query->whereDate('tanggal', '<=', $request->tanggal_to);

        // Sort
        if (!in_array($sortBy, ['nomor','tanggal','created_at'])) $sortBy = 'tanggal';
        $query->orderBy($sortBy, $sortOrder);

        $pos = $query->paginate($perPage)->withQueryString();

        return view('reporting.purchase_order_receiving_report.index', compact('pos'));
    }

    public function show(string $id)
    {
        $po = PurchaseOrder::with(['vendor'])->findOrFail($id);

        // List receiving headers for this PO with total qty per receiving
        $receivings = \DB::table('receivings as r')
            ->leftJoin('ekspedisis as e', 'e.id', '=', 'r.ekspedisi_id')
            ->selectRaw('r.id, r.nomor, r.tanggal, r.nama_ekspedisi, COALESCE(SUM(
                CASE WHEN rb.parent_id IS NULL THEN 
                    CASE WHEN EXISTS (SELECT 1 FROM receiving_barangs ch WHERE ch.parent_id = rb.id AND ch.deleted_at IS NULL) 
                         THEN (SELECT COALESCE(SUM(ch2.qty),0) FROM receiving_barangs ch2 WHERE ch2.parent_id = rb.id AND ch2.deleted_at IS NULL)
                         ELSE COALESCE(rb.qty,0) END
                ELSE 0 END
            ),0) as total_qty')
            ->join('receiving_barangs as rb', 'rb.receiving_id', '=', 'r.id')
            ->whereNull('r.deleted_at')
            ->whereNull('rb.deleted_at')
            ->where('r.purchase_order_id', $po->id)
            ->groupBy('r.id','r.nomor','r.tanggal','r.nama_ekspedisi')
            ->orderBy('r.tanggal','desc')
            ->get();

        return view('reporting.purchase_order_receiving_report.show', compact('po','receivings'));
    }
}

