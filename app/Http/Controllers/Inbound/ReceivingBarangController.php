<?php

namespace App\Http\Controllers\Inbound;

use Auth;
use App\Http\Controllers\Controller;
use App\Models\Receiving;
use App\Models\ReceivingBarang;
use App\Models\PurchaseOrder;
use App\Models\Vendor;
use App\Models\Barang;
use App\Models\BarangVarian;
use App\Models\Ekspedisi; // tabel: ekspedisis
use App\Models\Gudang;
use App\Models\ReportStokPosView;
use App\Models\StokBarang;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Carbon\Carbon;

class ReceivingBarangController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.receiving_barangs')->only(['index', 'show']);
        $this->middleware('permission:create.receiving_barangs')->only(['create', 'store']);
        $this->middleware('permission:edit.receiving_barangs')->only(['edit', 'update']);
        $this->middleware('permission:delete.receiving_barangs')->only(['destroy', 'forceDelete', 'restore']);
        // Optional: permissions for verify/unverify (align with app's permission naming)
        // $this->middleware('permission:verify.receiving_barangs')->only(['verify']);
        // $this->middleware('permission:unverify.receiving_barangs')->only(['unverify']);
    }

    /**
     * Index: nomor, tanggal, vendor, ekspedisi, biaya_ekspedisi (lunas/tidak)
     */
    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 10);


        $query = $this->applyPenyediaScope(Receiving::query(),request()->user());

        $query->with(['vendor:id,nama_vendor', 'ekspedisi:id,nama_ekspedisi']);

        // Filter/search
        if ($request->filled('search')) {
            $s = trim($request->string('search'));
            $query->where(function ($q) use ($s) {
                $q->where('nomor', 'like', "%{$s}%")
                    ->orWhere('nama_vendor', 'like', "%{$s}%")
                    ->orWhere('nama_ekspedisi', 'like', "%{$s}%");
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('tanggal', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('tanggal', '<=', $request->date_to);
        }

        if ($request->filled('is_lunas')) {
            // '1' atau '0'
            $query->where('is_biaya_ekspedisi_lunas', (bool) $request->boolean('is_lunas'));
        }

        // Filter status verifikasi (opsional)
        if ($request->has('is_verified') && $request->is_verified !== '') {
            $query->where('is_verified', (bool) $request->boolean('is_verified'));
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $allowedSorts = ['nomor', 'tanggal', 'biaya_ekspedisi', 'created_at'];
        if (!in_array($sortBy, $allowedSorts, true)) $sortBy = 'created_at';
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $receiving_barangs = $query->paginate($perPage)->withQueryString();

        return view('inbound.receiving_barangs.index', compact('receiving_barangs'));
    }

    public function create(Request $request)
    {
        // $vendors    = Vendor::orderBy('nama_vendor')->get(['id', 'nama_vendor']);
        // $barangs    = Barang::orderBy('nama_barang')->get(['id', 'nama_barang', 'satuan']);
        // $ekspedisis = Ekspedisi::orderBy('nama_ekspedisi')->get(['id', 'nama_ekspedisi']);
        // $gudangs    = Gudang::orderBy('nama_gudang')->get(['id','nama_gudang']);

        $vendors    =  $this->applyPenyediaScope(Vendor::orderBy('nama_vendor'), request()->user())->get(['id', 'nama_vendor']);
        $barangs    =  $this->applyPenyediaScope(Barang::orderBy('nama_barang'), request()->user())->get(['id', 'nama_barang', 'satuan']);
        $ekspedisis =  $this->applyPenyediaScope(Ekspedisi::orderBy('nama_ekspedisi'), request()->user())->get(['id', 'nama_ekspedisi']);
        $gudangs    =  $this->applyPenyediaScope(Gudang::orderBy('nama_gudang'), request()->user())->get(['id', 'nama_gudang']);


        $purchaseOrder = null;

        // Optional: preselect dari PO
        if ($request->filled('purchase_order_id')) {
            $purchaseOrder = PurchaseOrder::find($request->purchase_order_id);
        }

        return view('inbound.receiving_barangs.create', compact('vendors', 'barangs', 'ekspedisis', 'gudangs', 'purchaseOrder'));
    }

    /**
     * Verifikasi Receiving (AJAX)
     */
    public function verify(Request $request, string $id)
    {
        try {
            $rcv = Receiving::with(['barangs' => function ($q) {
                $q->with(['children', 'barang:id,nama_barang,satuan']);
            }])->findOrFail($id);

            if ($rcv->is_verified) {
                return response()->json(['ok' => false, 'message' => 'Receiving sudah diverifikasi.'], 422);
            }

            DB::beginTransaction();

            // Log stok masuk (verify)
            $this->logStokForReceiving($rcv, +1, 'VERIFY RCV ' . ($rcv->nomor ?? $rcv->id));

            // Set verifikasi
            $rcv->is_verified = true;
            $rcv->verified_by = Auth::id();
            $rcv->verified_at = now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'));
            $rcv->unverified_at = null;
            $rcv->unverified_by = null;
            $rcv->unverified_reason = null;
            $rcv->save();

            DB::commit();

            ReportStokPosView::generate();

            return response()->json([
                'ok' => true,
                'message' => 'Receiving berhasil diverifikasi.',
                'data' => ['is_verified' => (bool)$rcv->is_verified],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['ok' => false, 'message' => 'Gagal verifikasi: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Batalkan verifikasi Receiving (AJAX)
     */
    public function unverify(Request $request, string $id)
    {
        try {
            $rcv = Receiving::with(['barangs' => function ($q) {
                $q->with(['children', 'barang:id,nama_barang,satuan']);
            }])->findOrFail($id);

            if (!$rcv->is_verified) {
                return response()->json(['ok' => false, 'message' => 'Receiving belum diverifikasi.'], 422);
            }

            if ($rcv->is_selesai) {
                return response()->json(['ok' => false, 'message' => 'Receiving sudah selesai. Tidak bisa batalkan verifikasi.'], 422);
            }

            $validator = Validator::make($request->all(), ['reason' => 'nullable|string|max:2000']);
            if ($validator->fails()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Validasi gagal.',
                    'errors'  => $validator->errors(),
                ], 422);
            }

            DB::beginTransaction();

            $reason = trim((string)($request->reason ?? ''));
            $label = 'UNVERIFY RCV ' . ($rcv->nomor ?? $rcv->id) . ($reason ? (' - ' . $reason) : '');
            // Log stok keluar (unverify)
            $this->logStokForReceiving($rcv, -1, $label);

            $rcv->is_verified = false;
            $rcv->unverified_by = Auth::id();
            $rcv->unverified_at = now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'));
            $rcv->unverified_reason = $reason ?: null;
            $rcv->verified_by = null;
            $rcv->verified_at = null;
            $rcv->save();

            DB::commit();

            // ReportStokPosView
            ReportStokPosView::generate();

            return response()->json([
                'ok' => true,
                'message' => 'Verifikasi Receiving dibatalkan.',
                'data' => ['is_verified' => (bool)$rcv->is_verified],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['ok' => false, 'message' => 'Gagal batalkan verifikasi: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Buat log stok untuk setiap baris receiving (parent dan child).
     * $sign = +1 untuk verify (masuk), -1 untuk unverify (keluar balik).
     */
    private function logStokForReceiving(Receiving $rcv, int $sign, string $note = null): void
    {
        $gudangId = $rcv->gudang_id;
        $creator = Auth::id();
        $roots = $rcv->barangs()->whereNull('parent_id')->with(['children', 'barang:id,satuan'])->get();

        foreach ($roots as $parent) {
            $children = $parent->children;
            $hasChildren = $children && $children->count() > 0;
            $qtyParent = (int) $parent->qty;
            if ($hasChildren) {
                $qtyParent = (int) $children->sum('qty');
            }

            StokBarang::create([
                'barang_id'        => $parent->barang_id,
                'barang_varian_id' => null,
                'gudang_id'        => $gudangId,
                'qty'              => $sign * $qtyParent,
                'satuan'           => $parent->satuan ?? optional($parent->barang)->satuan,
                'keterangan'       => $note,
                'ref_model'        => \App\Models\ReceivingBarang::class,
                'ref_id'           => $parent->id,
                'created_by'       => $creator,
                'last_updated_by'  => $creator,
            ]);

            if ($hasChildren) {
                foreach ($children as $ch) {
                    StokBarang::create([
                        'barang_id'        => $parent->barang_id,
                        'barang_varian_id' => $ch->barang_varian_id,
                        'gudang_id'        => $gudangId,
                        'qty'              => $sign * (int) $ch->qty,
                        'satuan'           => $ch->satuan ?? $parent->satuan ?? optional($parent->barang)->satuan,
                        'keterangan'       => $note,
                        'ref_model'        => \App\Models\ReceivingBarang::class,
                        'ref_id'           => $ch->id,
                        'created_by'       => $creator,
                        'last_updated_by'  => $creator,
                    ]);
                }
            }
        }
    }

    /**
     * Store Receiving + detail
     *
     * Struktur items sama seperti PO:
     * items[idx] => parent (barang_id, qty?, satuan?, harga?)
     *   varian => [ [barang_id, barang_varian_id, qty, satuan?, harga?], ... ]
     * Aturan:
     * - Jika varian ada, qty parent = SUM semua varian.
     * - Deduplikasi item/varian dengan penjumlahan qty.
     */
    public function store(Request $request)
    {
        // Normalisasi string kosong ke null
        foreach (['catatan'] as $f) {
            if ($request->$f === '') $request->merge([$f => null]);
        }

        $validator = Validator::make($request->all(), [
            'nomor'            => ['nullable', 'string', 'max:190', \App\Support\ProyekAktif::unique('receivings', 'nomor')],
            'tanggal'          => 'required|date',
            'vendor_id'        => 'required|exists:vendors,id',
            'ekspedisi_id'     => 'nullable|exists:ekspedisis,id',
            'gudang_id'        => 'required|exists:gudangs,id',
            'purchase_order_id' => 'nullable|exists:purchase_orders,id',

            'biaya_ekspedisi'  => 'nullable|integer|min:0',
            'is_biaya_ekspedisi_lunas' => 'nullable|boolean',
            'tanggal_lunas_biaya'      => 'nullable|date',

            // Items
            'items'                         => 'required|array|min:1',
            'items.*.barang_id'             => 'required|exists:barangs,id',
            'items.*.barang_varian_id'      => 'nullable|exists:barang_varians,id',
            'items.*.qty'                   => 'nullable|integer|min:0',
            'items.*.satuan'                => 'nullable|string|max:50',
            'items.*.harga'                 => 'nullable|integer|min:0',
            'items.*.purchase_order_barang_id' => 'nullable|exists:purchase_order_barangs,id',

            // Children
            'items.*.varian'                        => 'nullable|array',
            'items.*.varian.*.barang_id'            => 'required_with:items.*.varian|exists:barangs,id',
            'items.*.varian.*.barang_varian_id'     => 'nullable|exists:barang_varians,id',
            'items.*.varian.*.qty'                  => 'required_with:items.*.varian|integer|min:0',
            'items.*.varian.*.satuan'               => 'nullable|string|max:50',
            'items.*.varian.*.harga'                => 'nullable|integer|min:0',
            'items.*.varian.*.purchase_order_barang_id' => 'nullable|exists:purchase_order_barangs,id',
        ], [
            'tanggal.required'           => 'Tanggal wajib diisi',
            'vendor_id.required'         => 'Vendor wajib dipilih',
            'items.required'             => 'Minimal 1 item harus diisi',
            'items.*.barang_id.required' => 'Barang wajib dipilih',
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal menambahkan Receiving. Periksa kembali input Anda.');
        }

        // Konsistensi jika ada Purchase Order yang dipilih
        $po = null;
        if ($request->filled('purchase_order_id')) {
            $po = PurchaseOrder::with(['barangs'])->find($request->purchase_order_id);
            if (!$po) {
                return back()->withInput()->with('error', 'Purchase Order tidak ditemukan.');
            }
            if ((int)$po->vendor_id !== (int)$request->vendor_id) {
                return back()->withInput()->with('error', 'Vendor Receiving harus sama dengan Vendor pada Purchase Order.');
            }

            // Validasi POB id yang dikirim berada di dalam PO tersebut dan match dengan baris barang/varian
            $pobById = $po->barangs->keyBy('id');
            $itemsInput = $request->input('items', []);
            foreach ($itemsInput as $row) {
                $parentPob = $row['purchase_order_barang_id'] ?? null;
                if ($parentPob) {
                    $pob = $pobById->get((int)$parentPob);
                    if (!$pob || (int)$pob->barang_id !== (int)($row['barang_id'] ?? 0)) {
                        return back()->withInput()->with('error', 'Baris parent tidak sesuai dengan Purchase Order terpilih.');
                    }
                }

                if (!empty($row['varian']) && is_array($row['varian'])) {
                    foreach ($row['varian'] as $ch) {
                        $childPob = $ch['purchase_order_barang_id'] ?? null;
                        if ($childPob) {
                            $cp = $pobById->get((int)$childPob);
                            $varId = $ch['barang_varian_id'] ?? null;
                            if (!$cp || (int)$cp->barang_id !== (int)($row['barang_id'] ?? 0) || (int)($cp->barang_varian_id ?? 0) !== (int)($varId ?? 0)) {
                                return back()->withInput()->with('error', 'Baris varian tidak sesuai dengan Purchase Order terpilih.');
                            }
                        }
                    }
                }
            }
        }

        $nomor = $request->nomor ?: $this->generateNomor('RCV');

        // Normalisasi items
        [$parents, $childrenByParent, $poMapByParent] = $this->normalizeItems($request->input('items', []));

        if (empty($parents)) {
            return back()
                ->withInput()
                ->with('error', 'Gagal menambahkan Receiving. Tidak ada item dengan qty > 0.');
        }

        try {
            DB::beginTransaction();

            // Ambil referensi vendor/ekspedisi utk nama cache
            $vendor = Vendor::find($request->vendor_id);
            $ekspedisi = $request->ekspedisi_id ? Ekspedisi::find($request->ekspedisi_id) : null;

            // Header
            $rcv = Receiving::create([
                'nomor'            => $nomor,
                'purchase_order_id' => $request->purchase_order_id,
                'tanggal'          => $request->tanggal,
                'tanggal_indonesia' => Carbon::parse($request->tanggal)->timezone(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->translatedFormat('d/m/Y'),
                'vendor_id'        => $request->vendor_id,
                'nama_vendor'      => optional($vendor)->nama_vendor,
                'ekspedisi_id'     => $request->ekspedisi_id,
                'nama_ekspedisi'   => optional($ekspedisi)->nama_ekspedisi,
                'gudang_id'        => $request->gudang_id,
                'biaya_ekspedisi'  => (int) ($request->biaya_ekspedisi ?? 0),
                'is_biaya_ekspedisi_lunas' => (bool) $request->boolean('is_biaya_ekspedisi_lunas'),
                'tanggal_lunas_biaya'      => $request->tanggal_lunas_biaya,
                'catatan'          => $request->catatan,
                'created_by'       => Auth::id(),
                'last_updated_by'  => Auth::id(),
            ]);

             $rcv->update([
                'penyedia_id'=>$request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null)
            ]);


            // Detail
            foreach ($parents as $p) {
                $parent = $rcv->barangs()->create([
                    'barang_id'        => $p['barang_id'],
                    'barang_varian_id' => null,
                    'qty'              => (int) ($p['qty'] ?? 0),
                    'satuan'           => $p['satuan'] ?? null,
                    'harga'            => (int) ($p['harga'] ?? 0),
                    'parent_id'        => null,
                    'purchase_order_barang_id' => $poMapByParent[$p['barang_id']]['parent_pob_id'] ?? null,
                ]);

                // Children (varian)
                $children = $childrenByParent[$p['barang_id']] ?? [];
                foreach ($children as $ch) {
                    $rcv->barangs()->create([
                        'barang_id'        => $p['barang_id'],
                        'barang_varian_id' => $ch['barang_varian_id'] ?? null,
                        'qty'              => (int) ($ch['qty'] ?? 0),
                        'satuan'           => $ch['satuan'] ?? $p['satuan'] ?? null,
                        'harga'            => (int) ($ch['harga'] ?? 0),
                        'parent_id'        => $parent->id,
                        'purchase_order_barang_id' => $ch['purchase_order_barang_id'] ?? null,
                    ]);
                }
            }

            DB::commit();

            return redirect()
                ->route('receiving_barangs.index')
                ->with('success', 'Receiving ' . $rcv->nomor . ' berhasil dibuat.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->with('error', 'Gagal menambahkan Receiving: ' . $e->getMessage());
        }
    }

    public function show(string $id)
    {
        try {
            $rcv = Receiving::with([
                'vendor',
                'ekspedisi',
                'barangs.barang',
                'barangs.varianBarang',
                'barangs.children.varianBarang',
                'creator',
                'updater',
                'deleter',
                'purchaseOrder',
            ])->findOrFail($id);

            return view('inbound.receiving_barangs.show', compact('rcv'));
        } catch (\Exception $e) {
            return redirect()->route('receiving_barangs.index')->with('error', 'Receiving tidak ditemukan');
        }
    }

    public function printPdf(string $id)
    {
        $rcv = $this->applyPenyediaScope(
            Receiving::with([
                'vendor',
                'ekspedisi',
                'gudang',
                'purchaseOrder',
                'barangs.barang',
                'barangs.varianBarang',
                'barangs.children.varianBarang',
                'barangs.children.barang',
            ]),
            Auth::user()
        )->findOrFail($id);

        $pdf = Pdf::loadView('inbound.receiving_barangs.pdf', compact('rcv'))
            ->setPaper('A4', 'portrait')
            ->setOptions([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => true,
            ]);

        $filename = 'RCV-' . ($rcv->nomor ?: $rcv->id) . '.pdf';
        return $pdf->stream($filename);
    }

    public function edit(string $id)
    {
        try {
            $rcv = Receiving::with([
                'vendor:id,nama_vendor',
                'ekspedisi:id,nama_ekspedisi',
                'barangs' => function ($q) {
                    $q->with([
                        'barang:id,kode_barang,nama_barang,satuan',
                        'varianBarang:id,barang_id,nama_varian,barcode_varian',
                        'children' => function ($c) {
                            $c->with(['varianBarang:id,barang_id,nama_varian,barcode_varian']);
                        },
                    ])->orderBy('id');
                },
            ])->findOrFail($id);

            // Susun prefillItems sesuai struktur form (mirip PO edit)
            $prefillItems = [];
            $idx = 0;

            $roots = $rcv->barangs->whereNull('parent_id')->values();
            foreach ($roots as $root) {
                $barang = $root->barang;
                $children = $root->children; // varian

                if ($children && $children->count() > 0) {
                    $parent = [
                        'barang_id'         => $root->barang_id,
                        'barang_varian_id'  => null,
                        'satuan'            => $root->satuan ?: optional($barang)->satuan ?: '-',
                        'qty'               => 0, // dihitung oleh JS dari total anak
                        'purchase_order_barang_id' => $root->purchase_order_barang_id,
                        'varian'            => [],
                        '__meta'            => [
                            'barang_nama' => optional($barang)->nama_barang ?? '-',
                            'kode'        => optional($barang)->kode_barang ?? '-',
                            'satuan'      => optional($barang)->satuan ?? ($root->satuan ?? '-'),
                            'has_variants' => 1,
                        ],
                        '__meta_var'        => [],
                    ];

                    $chIdx = 0;
                    foreach ($children as $ch) {
                        $var = $ch->varianBarang;
                        $parent['varian'][$chIdx] = [
                            'barang_id'         => $root->barang_id,
                            'barang_varian_id'  => $ch->barang_varian_id,
                            'satuan'            => $ch->satuan ?: optional($barang)->satuan ?: '-',
                            'qty'               => (int) $ch->qty,
                            'purchase_order_barang_id' => $ch->purchase_order_barang_id,
                        ];
                        $parent['__meta_var'][$chIdx] = [
                            'barcode' => optional($var)->barcode_varian ?? '-',
                            'label'   => optional($var)->nama_varian ?? '-',
                        ];
                        $chIdx++;
                    }

                    $prefillItems[$idx] = $parent;
                    $idx++;
                } else {
                    $prefillItems[$idx] = [
                        'barang_id'         => $root->barang_id,
                        'barang_varian_id'  => null,
                        'satuan'            => $root->satuan ?: optional($barang)->satuan ?: '-',
                        'qty'               => (int) $root->qty,
                        'purchase_order_barang_id' => $root->purchase_order_barang_id,
                        '__meta'            => [
                            'barang_nama' => optional($barang)->nama_barang ?? '-',
                            'kode'        => optional($barang)->kode_barang ?? '-',
                            'satuan'      => optional($barang)->satuan ?? ($root->satuan ?? '-'),
                            'has_variants' => 0,
                        ],
                    ];
                    $idx++;
                }
            }
            // $vendors = $this->applyPenyediaScope(Vendor::orderBy('nama_vendor'),request()->user())->get(['id', 'nama_vendor']);
            $vendors    =  $this->applyPenyediaScope(Vendor::orderBy('nama_vendor'), request()->user())->get(['id', 'nama_vendor']);
            $barangs    =  $this->applyPenyediaScope(Barang::orderBy('nama_barang'), request()->user())->get(['id', 'nama_barang', 'satuan']);
            $ekspedisis =  $this->applyPenyediaScope(Ekspedisi::orderBy('nama_ekspedisi'), request()->user())->get(['id', 'nama_ekspedisi']);
            $gudangs    =  $this->applyPenyediaScope(Gudang::orderBy('nama_gudang'), request()->user())->get(['id', 'nama_gudang']);

            return view('inbound.receiving_barangs.edit', [
                'rcv'          => $rcv,
                'vendors'      => $vendors,
                'barangs'      => $barangs,
                'ekspedisis'   => $ekspedisis,
                'gudangs'      => $gudangs,
                'prefillItems' => $prefillItems,
            ]);
        } catch (\Exception $e) {
            return redirect()->route('receiving_barangs.index')
                ->with('error', 'Receiving tidak ditemukan');
        }
    }

    public function update(Request $request, string $id)
    {
        foreach (['catatan'] as $f) {
            if ($request->$f === '') $request->merge([$f => null]);
        }

        $rcv = Receiving::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'nomor'            => [
                'nullable',
                'string',
                'max:190',
                \App\Support\ProyekAktif::unique('receivings', 'nomor')->ignore($rcv->id),
            ],
            'tanggal'          => 'required|date',
            'vendor_id'        => 'required|exists:vendors,id',
            'ekspedisi_id'     => 'nullable|exists:ekspedisis,id',
            'gudang_id'        => 'required|exists:gudangs,id',
            'purchase_order_id' => 'nullable|exists:purchase_orders,id',

            'biaya_ekspedisi'  => 'nullable|integer|min:0',
            'is_biaya_ekspedisi_lunas' => 'nullable|boolean',
            'tanggal_lunas_biaya'      => 'nullable|date',

            // Items
            'items'                         => 'required|array|min:1',
            'items.*.barang_id'             => 'required|exists:barangs,id',
            'items.*.barang_varian_id'      => 'nullable|exists:barang_varians,id',
            'items.*.qty'                   => 'nullable|integer|min:0',
            'items.*.satuan'                => 'nullable|string|max:50',
            'items.*.harga'                 => 'nullable|integer|min:0',
            'items.*.purchase_order_barang_id' => 'nullable|exists:purchase_order_barangs,id',

            // Children
            'items.*.varian'                        => 'nullable|array',
            'items.*.varian.*.barang_id'            => 'required_with:items.*.varian|exists:barangs,id',
            'items.*.varian.*.barang_varian_id'     => 'nullable|exists:barang_varians,id',
            'items.*.varian.*.qty'                  => 'required_with:items.*.varian|integer|min:0',
            'items.*.varian.*.satuan'               => 'nullable|string|max:50',
            'items.*.varian.*.harga'                => 'nullable|integer|min:0',
            'items.*.varian.*.purchase_order_barang_id' => 'nullable|exists:purchase_order_barangs,id',
        ], [
            'tanggal.required'           => 'Tanggal wajib diisi',
            'vendor_id.required'         => 'Vendor wajib dipilih',
            'items.required'             => 'Minimal 1 item harus diisi',
            'items.*.barang_id.required' => 'Barang wajib dipilih',
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal mengubah Receiving. Periksa kembali input Anda.');
        }

        $po = null;
        if ($request->filled('purchase_order_id')) {
            $po = PurchaseOrder::with(['barangs'])->find($request->purchase_order_id);
            if (!$po) {
                return back()->withInput()->with('error', 'Purchase Order tidak ditemukan.');
            }
            if ((int)$po->vendor_id !== (int)$request->vendor_id) {
                return back()->withInput()->with('error', 'Vendor Receiving harus sama dengan Vendor pada Purchase Order.');
            }

            $referenceError = $this->validatePurchaseOrderItemReferences($po, $request->input('items', []));
            if ($referenceError) {
                return back()->withInput()->with('error', $referenceError);
            }
        }

        $nomor = $request->filled('nomor') ? $request->nomor : ($rcv->nomor ?: $this->generateNomor('RCV'));

        // Normalisasi items
        [$parents, $childrenByParent, $poMapByParent] = $this->normalizeItems($request->input('items', []));

        if (empty($parents)) {
            return back()
                ->withInput()
                ->with('error', 'Gagal mengubah Receiving. Tidak ada item dengan qty > 0.');
        }

        try {
            DB::beginTransaction();

            $vendor    = Vendor::find($request->vendor_id);
            $ekspedisi = $request->ekspedisi_id ? Ekspedisi::find($request->ekspedisi_id) : null;

            // Update header
            $rcv->update([
                'nomor'            => $nomor,
                'purchase_order_id' => $request->purchase_order_id,
                'tanggal'          => $request->tanggal,
                'tanggal_indonesia' => Carbon::parse($request->tanggal)->timezone(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->translatedFormat('d/m/Y'),
                'vendor_id'        => $request->vendor_id,
                'nama_vendor'      => optional($vendor)->nama_vendor,
                'ekspedisi_id'     => $request->ekspedisi_id,
                'nama_ekspedisi'   => optional($ekspedisi)->nama_ekspedisi,
                'gudang_id'        => $request->gudang_id,
                'biaya_ekspedisi'  => (int) ($request->biaya_ekspedisi ?? 0),
                'is_biaya_ekspedisi_lunas' => (bool) $request->boolean('is_biaya_ekspedisi_lunas'),
                'tanggal_lunas_biaya'      => $request->tanggal_lunas_biaya,
                'catatan'          => $request->catatan,
                'last_updated_by'  => Auth::id(),
            ]);

            // Sinkron detail: mirip PO
            $existingRoots = $rcv->barangs()
                ->whereNull('parent_id')
                ->with('children')
                ->get();

            $existingByBarang = $existingRoots->keyBy('barang_id');
            $targetBarangIds  = collect($parents)->pluck('barang_id')->map(fn($v) => (int)$v)->unique()->all();

            foreach ($parents as $p) {
                $barangId = (int)$p['barang_id'];
                $targetChildren = $childrenByParent[$barangId] ?? [];
                $hasVariants = !empty($targetChildren);

                // Pastikan parent ada
                $parent = $existingByBarang->get($barangId);
                if (!$parent) {
                    $parent = $rcv->barangs()->create([
                        'barang_id'        => $barangId,
                        'barang_varian_id' => null,
                        'qty'              => 0,
                        'satuan'           => $p['satuan'] ?? null,
                        'harga'            => (int) ($p['harga'] ?? 0),
                        'parent_id'        => null,
                        'purchase_order_barang_id' => $poMapByParent[$barangId]['parent_pob_id'] ?? null,
                    ]);
                    $existingByBarang->put($barangId, $parent);
                } else {
                    $parent->satuan = $p['satuan'] ?? $parent->satuan;
                    if (array_key_exists('harga', $p)) {
                        $parent->harga = (int) ($p['harga'] ?? 0);
                    }
                    // update POB map jika ada
                    if (!empty($poMapByParent[$barangId]['parent_pob_id'])) {
                        $parent->purchase_order_barang_id = $poMapByParent[$barangId]['parent_pob_id'];
                    }
                    $parent->save();
                }

                if ($hasVariants) {
                    $existingChildren = $parent->children()->get()->keyBy('barang_varian_id');
                    $sumQty = 0;

                    foreach ($targetChildren as $ch) {
                        $bvid = $ch['barang_varian_id'] ?? null;
                        if (!$bvid) continue;

                        $sumQty += (int) ($ch['qty'] ?? 0);

                        $existChild = $existingChildren->get($bvid);
                        if ($existChild) {
                            $existChild->qty    = (int) ($ch['qty'] ?? 0);
                            $existChild->satuan = $ch['satuan'] ?? $existChild->satuan;
                            if (array_key_exists('harga', $ch)) {
                                $existChild->harga = (int) ($ch['harga'] ?? 0);
                            }
                            if (!empty($ch['purchase_order_barang_id'])) {
                                $existChild->purchase_order_barang_id = $ch['purchase_order_barang_id'];
                            }
                            $existChild->save();

                            $existingChildren->forget($bvid);
                        } else {
                            $rcv->barangs()->create([
                                'barang_id'        => $barangId,
                                'barang_varian_id' => $bvid,
                                'qty'              => (int) ($ch['qty'] ?? 0),
                                'satuan'           => $ch['satuan'] ?? ($parent->satuan ?? null),
                                'harga'            => (int) ($ch['harga'] ?? 0),
                                'parent_id'        => $parent->id,
                                'purchase_order_barang_id' => $ch['purchase_order_barang_id'] ?? null,
                            ]);
                        }
                    }

                    // Hapus child sisa
                    foreach ($existingChildren as $leftover) {
                        $leftover->delete();
                    }

                    // qty parent = total anak
                    $parent->qty = $sumQty;
                    $parent->save();
                } else {
                    // Non-varian: hapus anak-anak, set qty parent dari input
                    $existingChildren = $parent->children()->get();
                    foreach ($existingChildren as $c) $c->delete();

                    $parent->qty = (int) ($p['qty'] ?? 0);
                    $parent->save();
                }
            }

            // Hapus parent yang tidak ada di input
            foreach ($existingRoots as $root) {
                if (!in_array((int)$root->barang_id, $targetBarangIds, true)) {
                    foreach ($root->children()->get() as $c) $c->delete();
                    $root->delete();
                }
            }

            DB::commit();

            return redirect()
                ->route('receiving_barangs.index')
                ->with('success', 'Receiving ' . $rcv->nomor . ' berhasil diperbarui.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->with('error', 'Gagal mengubah Receiving: ' . $e->getMessage());
        }
    }

    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            $rcv = Receiving::findOrFail($id);
            $nomor = $rcv->nomor;

            $rcv->deleted_by = auth()->id();
            $rcv->save();
            $rcv->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Receiving "' . $nomor . '" berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus Receiving',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function restore(string $id)
    {
        try {
            DB::beginTransaction();
            $rcv = Receiving::withTrashed()->findOrFail($id);
            $rcv->restore();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Receiving berhasil dipulihkan',
                'data'    => $rcv
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal memulihkan Receiving',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function forceDelete(string $id)
    {
        try {
            DB::beginTransaction();
            $rcv = Receiving::withTrashed()->findOrFail($id);
            $rcv->forceDelete();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Receiving berhasil dihapus permanen'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal hapus permanen Receiving',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function audits(string $id)
    {
        try {
            $rcv = Receiving::findOrFail($id);
            $audits = method_exists($rcv, 'audits')
                ? $rcv->audits()->with('user')->orderBy('created_at', 'desc')->get()
                : collect([]);

            return response()->json([
                'success' => true,
                'message' => 'Audit log berhasil diambil',
                'data'    => $audits
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil audit log',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    /**
     * AJAX: daftar barang + varians untuk modal
     */
    public function ajaxBarangModal(Request $request)
    {
        $q = trim($request->get('q', ''));
        $perPage = (int) $request->get('per_page', 10);

        $query = Barang::with(['varians'])
            ->when($q, function ($qb) use ($q) {
                $qb->where('nama_barang', 'like', "%{$q}%")
                    ->orWhere('kode_barang', 'like', "%{$q}%")
                    ->orWhere('barcode_barang', 'like', "%{$q}%");
            })
            ->orderBy('nama_barang');

        $barangs = $query->paginate($perPage);

        $result = $barangs->getCollection()->map(function ($b) {
            return [
                'id'            => $b->id,
                'kode_barang'   => $b->kode_barang,
                'nama_barang'   => $b->nama_barang,
                'satuan'        => $b->satuan,
                'merk'          => $b->merk ?? null,
                'harga_beli'    => $b->harga_beli ?? 0,
                'harga_jual'    => $b->harga_jual ?? 0,
                'varians'       => $b->varians->map(function ($v) use ($b) {
                    return [
                        'id'             => $v->id,
                        'barcode_varian' => $v->barcode_varian,
                        'label'          => $v->nama_varian,
                        'barang_id'      => $b->id,
                    ];
                })->values(),
            ];
        });

        return response()->json([
            'data'         => $result,
            'current_page' => $barangs->currentPage(),
            'per_page'     => $barangs->perPage(),
            'total'        => $barangs->total(),
        ]);
    }

    /**
     * AJAX: lookup barcode -> varian/barang
     */
    public function ajaxLookupBarcode(Request $r)
    {
        $barcode = trim($r->query('barcode', ''));

        $var = BarangVarian::with('barang')->where('barcode_varian', $barcode)->first();
        if ($var) {
            return response()->json([
                'type'   => 'varian',
                'barang' => [
                    'id' => $var->barang->id,
                    'kode_barang' => $var->barang->kode_barang,
                    'nama_barang' => $var->barang->nama_barang,
                    'satuan'      => $var->barang->satuan,
                    'harga_beli'  => $var->barang->harga_beli ?? 0
                ],
                'varian' => [
                    'id' => $var->id,
                    'barcode_varian' => $var->barcode_varian,
                    'label' => $var->nama_varian
                ],
            ]);
        }

        $b = Barang::where('barcode_barang', $barcode)
            ->orWhere('kode_barang', $barcode)
            ->first();

        if ($b) {
            return response()->json([
                'type'   => 'barang',
                'barang' => [
                    'id' => $b->id,
                    'kode_barang' => $b->kode_barang,
                    'nama_barang' => $b->nama_barang,
                    'satuan'      => $b->satuan,
                    'harga_beli'  => $b->harga_beli ?? 0
                ],
            ]);
        }

        return response()->json(['message' => 'not found'], 404);
    }

    /**
     * AJAX: list varians untuk satu barang
     */
    public function ajaxVarians(Barang $barang)
    {
        return $barang->varians()->get(['id', 'barcode_varian as barcode_varian', 'nama_varian as label']);
    }

    /**
     * AJAX: List PO by vendor (verified & not finished)
     */
    public function ajaxPOByVendor(Request $request)
    {
        $vendorId = (int) $request->query('vendor_id');
        $ignoreReceivingId = (int) $request->query('ignore_receiving_id') ?: null;
        if ($vendorId <= 0) {
            return response()->json([]);
        }

        $pos = PurchaseOrder::query()
            ->with(['barangs' => function ($q) {
                $q->whereNull('parent_id')->with('varian');
            }])
            ->where('vendor_id', $vendorId)
            ->where('is_verified', true)
            ->where(function ($q) {
                $q->where('is_selesai', false)->orWhereNull('is_selesai');
            })
            ->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->get(['id', 'nomor', 'tanggal', 'jumlah_qty']);

        $result = $pos->map(function ($po) use ($ignoreReceivingId) {
            $sisaQty = $this->remainingQtyForPurchaseOrder($po, $ignoreReceivingId);

            return [
                'id'          => $po->id,
                'nomor'       => $po->nomor,
                'tanggal'     => optional($po->tanggal)->format('d-m-Y'),
                'jumlah_qty'  => (int) ($po->jumlah_qty ?? 0),
                'sisa_qty'    => $sisaQty,
            ];
        })->filter(fn ($po) => (int) $po['sisa_qty'] > 0)->values();

        return response()->json($result);
    }

    /**
     * AJAX: Items of a Purchase Order (grouped per parent barang with varians)
     */
    public function ajaxPOItems(Request $request, PurchaseOrder $po)
    {
        $ignoreReceivingId = (int) $request->query('ignore_receiving_id') ?: null;
        $receivedByPob = $this->receivedQtyByPurchaseOrderBarang($po, $ignoreReceivingId);

        $roots = $po->barangs()
            ->whereNull('parent_id')
            ->with([
                'barang:id,kode_barang,nama_barang,satuan',
                'varian' => function ($q) {
                    $q->with(['varianBarang:id,barang_id,nama_varian,barcode_varian']);
                },
            ])
            ->orderBy('id')
            ->get();

        $items = [];
        foreach ($roots as $root) {
            $barang = $root->barang;
            $children = $root->varian; // collection
            $hasVariants = $children && $children->count() > 0;

            $item = [
                'barang' => [
                    'id'           => $root->barang_id,
                    'kode_barang'  => optional($barang)->kode_barang,
                    'nama_barang'  => optional($barang)->nama_barang,
                    'satuan'       => optional($barang)->satuan,
                ],
                'has_variants' => $hasVariants ? 1 : 0,
                'qty'          => 0,
                'order_qty'    => (int) $root->qty,
                'qty_po'       => (int) $root->qty,
                'received_qty' => 0,
                'qty_received' => 0,
                'remaining_qty'=> 0,
                'qty_remaining'=> 0,
                'pob_id'       => $root->id,
                'varians'      => [],
            ];

            if ($hasVariants) {
                $parentOrdered = 0;
                $parentReceived = 0;
                $parentRemaining = 0;

                foreach ($children as $ch) {
                    $vb = $ch->varianBarang;
                    $orderedQty = (int) $ch->qty;
                    $receivedQty = (int) ($receivedByPob[$ch->id] ?? 0);
                    $remainingQty = max(0, $orderedQty - $receivedQty);

                    $parentOrdered += $orderedQty;
                    $parentReceived += $receivedQty;
                    $parentRemaining += $remainingQty;

                    if ($remainingQty <= 0) {
                        continue;
                    }

                    $item['varians'][] = [
                        'barang_varian_id' => $ch->barang_varian_id,
                        'barcode_varian'   => optional($vb)->barcode_varian,
                        'label'            => optional($vb)->nama_varian,
                        'qty'              => $remainingQty,
                        'order_qty'        => $orderedQty,
                        'qty_po'           => $orderedQty,
                        'received_qty'     => $receivedQty,
                        'qty_received'     => $receivedQty,
                        'remaining_qty'    => $remainingQty,
                        'qty_remaining'    => $remainingQty,
                        'pob_id'           => $ch->id,
                    ];
                }

                if ($parentRemaining <= 0) {
                    continue;
                }

                $item['qty'] = $parentRemaining;
                $item['order_qty'] = $parentOrdered;
                $item['qty_po'] = $parentOrdered;
                $item['received_qty'] = $parentReceived;
                $item['qty_received'] = $parentReceived;
                $item['remaining_qty'] = $parentRemaining;
                $item['qty_remaining'] = $parentRemaining;
            } else {
                $orderedQty = (int) $root->qty;
                $receivedQty = (int) ($receivedByPob[$root->id] ?? 0);
                $remainingQty = max(0, $orderedQty - $receivedQty);

                if ($remainingQty <= 0) {
                    continue;
                }

                $item['qty'] = $remainingQty;
                $item['received_qty'] = $receivedQty;
                $item['qty_received'] = $receivedQty;
                $item['remaining_qty'] = $remainingQty;
                $item['qty_remaining'] = $remainingQty;
            }

            $items[] = $item;
        }

        return response()->json([
            'po_id' => $po->id,
            'nomor' => $po->nomor,
            'items' => $items,
        ]);
    }

    /**
     * Normalisasi & deduplikasi items:
     * - return [$parents, $childrenByParent, $poMapByParent]
     * - $parents: array baris parent siap insert/update
     * - $childrenByParent[barang_id]: array anak (varian) siap insert/update
     * - $poMapByParent[barang_id]: ['parent_pob_id' => ?, 'children' => [varian_id => pob_id]]
     */
    private function normalizeItems(array $rawItems): array
    {
        $parents = [];           // keyed by barang_id
        $childrenByParent = [];  // map barang_id => [child rows...]
        $poMapByParent = [];     // map POB reference

        foreach ($rawItems as $it) {
            $barangId   = (int) ($it['barang_id'] ?? 0);
            $qtyParent  = (int) ($it['qty'] ?? 0);
            $satuan     = $it['satuan'] ?? null;
            $harga      = (int) ($it['harga'] ?? 0);
            $pobId      = $it['purchase_order_barang_id'] ?? null;

            if ($barangId <= 0) continue;

            $hasChildren = !empty($it['varian']) && is_array($it['varian']);

            if ($hasChildren) {
                foreach ($it['varian'] as $ch) {
                    $cVarianId = $ch['barang_varian_id'] ?? null;
                    $cQty      = (int) ($ch['qty'] ?? 0);
                    $cSatuan   = $ch['satuan'] ?? null;
                    $cHarga    = (int) ($ch['harga'] ?? 0);
                    $cPobId    = $ch['purchase_order_barang_id'] ?? null;

                    if ($cQty <= 0) continue;

                    $childrenByParent[$barangId] = $childrenByParent[$barangId] ?? [];

                    // dedup child per varian
                    $found = false;
                    foreach ($childrenByParent[$barangId] as &$ex) {
                        if (($ex['barang_varian_id'] ?? null) == $cVarianId) {
                            $ex['qty'] += $cQty;
                            $found = true;
                            break;
                        }
                    }
                    unset($ex);

                    if (!$found) {
                        $childrenByParent[$barangId][] = [
                            'barang_varian_id' => $cVarianId,
                            'qty'              => $cQty,
                            'satuan'           => $cSatuan,
                            'harga'            => $cHarga,
                            'purchase_order_barang_id' => $cPobId,
                        ];
                    }

                    // map POB untuk child
                    if ($cVarianId) {
                        $poMapByParent[$barangId]['children'] = $poMapByParent[$barangId]['children'] ?? [];
                        $poMapByParent[$barangId]['children'][$cVarianId] = $cPobId;
                    }
                }

                $sumChild = array_sum(array_map(fn($x) => (int) $x['qty'], $childrenByParent[$barangId] ?? []));
                if ($sumChild > 0) {
                    $parents[$barangId] = [
                        'barang_id' => $barangId,
                        'qty'       => $sumChild,
                        'satuan'    => $satuan,
                        'harga'     => $harga,
                    ];
                    // map POB parent (opsional)
                    if ($pobId) {
                        $poMapByParent[$barangId]['parent_pob_id'] = $pobId;
                    }
                }
            } else {
                if ($qtyParent <= 0) continue;

                if (!isset($parents[$barangId])) {
                    $parents[$barangId] = [
                        'barang_id' => $barangId,
                        'qty'       => $qtyParent,
                        'satuan'    => $satuan,
                        'harga'     => $harga,
                    ];
                    if ($pobId) {
                        $poMapByParent[$barangId]['parent_pob_id'] = $pobId;
                    }
                } else {
                    $parents[$barangId]['qty'] += $qtyParent;
                }
            }
        }

        // cleanup
        $parents = array_values(array_filter($parents, fn($p) => (int)$p['qty'] > 0));
        foreach ($childrenByParent as $k => $arr) {
            $childrenByParent[$k] = array_values($arr);
        }

        return [$parents, $childrenByParent, $poMapByParent];
    }

    private function validatePurchaseOrderItemReferences(PurchaseOrder $po, array $itemsInput): ?string
    {
        $pobById = $po->barangs->keyBy('id');

        foreach ($itemsInput as $row) {
            $parentPob = $row['purchase_order_barang_id'] ?? null;
            if ($parentPob) {
                $pob = $pobById->get((int) $parentPob);
                if (!$pob || (int) $pob->barang_id !== (int) ($row['barang_id'] ?? 0)) {
                    return 'Baris parent tidak sesuai dengan Purchase Order terpilih.';
                }
            }

            if (!empty($row['varian']) && is_array($row['varian'])) {
                foreach ($row['varian'] as $ch) {
                    $childPob = $ch['purchase_order_barang_id'] ?? null;
                    if (!$childPob) {
                        continue;
                    }

                    $cp = $pobById->get((int) $childPob);
                    $varId = $ch['barang_varian_id'] ?? null;
                    if (!$cp || (int) $cp->barang_id !== (int) ($row['barang_id'] ?? 0) || (int) ($cp->barang_varian_id ?? 0) !== (int) ($varId ?? 0)) {
                        return 'Baris varian tidak sesuai dengan Purchase Order terpilih.';
                    }
                }
            }
        }

        return null;
    }

    private function receivedQtyByPurchaseOrderBarang(PurchaseOrder $po, ?int $ignoreReceivingId = null): array
    {
        return DB::table('receiving_barangs as rb')
            ->join('receivings as r', 'r.id', '=', 'rb.receiving_id')
            ->join('purchase_order_barangs as pob', 'pob.id', '=', 'rb.purchase_order_barang_id')
            ->where('pob.purchase_order_id', $po->id)
            ->whereNotNull('rb.purchase_order_barang_id')
            ->whereNull('rb.deleted_at')
            ->whereNull('r.deleted_at')
            ->whereNull('pob.deleted_at')
            ->when($ignoreReceivingId, fn ($q) => $q->where('r.id', '<>', $ignoreReceivingId))
            ->select('rb.purchase_order_barang_id', DB::raw('COALESCE(SUM(rb.qty), 0) as received_qty'))
            ->groupBy('rb.purchase_order_barang_id')
            ->pluck('received_qty', 'purchase_order_barang_id')
            ->map(fn ($qty) => (int) $qty)
            ->all();
    }

    private function remainingQtyForPurchaseOrder(PurchaseOrder $po, ?int $ignoreReceivingId = null): int
    {
        $po->loadMissing(['barangs.varian']);
        $receivedByPob = $this->receivedQtyByPurchaseOrderBarang($po, $ignoreReceivingId);
        $remainingQty = 0;

        foreach ($po->barangs->whereNull('parent_id') as $root) {
            $children = $root->varian;

            if ($children && $children->count() > 0) {
                foreach ($children as $child) {
                    $remainingQty += max(0, (int) $child->qty - (int) ($receivedByPob[$child->id] ?? 0));
                }

                continue;
            }

            $remainingQty += max(0, (int) $root->qty - (int) ($receivedByPob[$root->id] ?? 0));
        }

        return $remainingQty;
    }

    /**
     * Generator nomor receiving: PREFIX-YYYYMMDD-XXXX
     */
    private function generateNomor(string $prefix = 'RCV'): string
    {
        $prefix = $prefix . '-' . now()->format('Ymd') . '-';
        $last = Receiving::withTrashed()
            ->where('nomor', 'like', $prefix . '%')
            ->orderBy('nomor', 'desc')
            ->value('nomor');

        $seq = 1;
        if ($last && preg_match('/-(\d{4})$/', $last, $m)) {
            $seq = (int)$m[1] + 1;
        }
        return $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
    }
}
