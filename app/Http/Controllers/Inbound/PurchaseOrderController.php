<?php

namespace App\Http\Controllers\Inbound;

use Auth;
use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderBarang;
use App\Models\Vendor;
use App\Models\Barang;
use App\Models\BarangVarian;
use App\Models\KategoriBarang;
use App\Models\ReportStokPosView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use \Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

use SimpleSoftwareIO\QrCode\Facades\QrCode;



class PurchaseOrderController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.purchase_orders')->only(['index', 'show']);
        $this->middleware('permission:create.purchase_orders')->only(['create', 'store']);
        $this->middleware('permission:edit.purchase_orders')->only(['edit', 'update']);
        $this->middleware('permission:delete.purchase_orders')->only(['destroy', 'forceDelete', 'restore']);
    }

    

    /**
     * Display a listing of the resource.
     * index fields: nomor, tanggal, deadline_progress, vendor, jumlah qty
     */
    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 10);

        $query = $this->applyPenyediaScope(PurchaseOrder::query(), $request->user())
            ->with(['vendor']);


            // return $query->toSql();
        // Search (nomor / vendor)
        if ($request->filled('search')) {
            $query->search($request->string('search'));
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $allowedSorts = ['nomor', 'tanggal', 'deadline_progress', 'created_at'];
        if (!in_array($sortBy, $allowedSorts, true)) $sortBy = 'created_at';
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $purchase_orders = $query->paginate($perPage)->withQueryString();

        return view('inbound.purchase_orders.index', compact('purchase_orders'));
    }

    public function create()
    {
        $vendors = $this->applyPenyediaScope(Vendor::orderBy('nama_vendor'),request()->user())->get(['id', 'nama_vendor']);
        $barangs = $this->applyPenyediaScope(Barang::orderBy('nama_barang'),request()->user())->get(['id', 'nama_barang', 'satuan']);
        $kategoriBarangs = $this->applyPenyediaScope(KategoriBarang::orderBy('nama_kategori_barang'), request()->user())
            ->get(['id', 'nama_kategori_barang']);
        // varian bisa di-load via ajax di form
        return view('inbound.purchase_orders.create', compact('vendors', 'barangs', 'kategoriBarangs'));
    }

    /**
     * Store a newly created Purchase Order in storage.
     */

    public function store(Request $request)
    {

        // return $request;
        // Kosong -> null
        if ($request->catatan === '') {
            $request->merge(['catatan' => null]);
        }

        // VALIDASI
        $validator = Validator::make($request->all(), [
            'nomor'             => ['nullable', 'string', 'max:190', \App\Support\ProyekAktif::unique('purchase_orders', 'nomor')],
            'tanggal'           => 'required|date',               // sudah Y-m-d dari hidden input
            'deadline_progress'  => 'nullable|date|after_or_equal:tanggal',
            'deadline_barang_tiba'  => 'nullable|date|after_or_equal:tanggal',
            'vendor_id'         => 'required|exists:vendors,id',

            // Item parent
            'items'                         => 'required|array|min:1',
            'items.*.barang_id'             => 'required|exists:barangs,id',
            'items.*.barang_varian_id'      => 'nullable|exists:barang_varians,id',
            'items.*.qty'                   => 'nullable|integer|min:0',
            'items.*.satuan'                => 'nullable|string|max:50',
            'items.*.harga'                 => 'nullable|integer|min:0',

            // Varian anak (opsional)
            'items.*.varian'                        => 'nullable|array',
            'items.*.varian.*.barang_id'            => 'required_with:items.*.varian|exists:barangs,id',
            'items.*.varian.*.barang_varian_id'     => 'nullable|exists:barang_varians,id',
            'items.*.varian.*.qty'                  => 'required_with:items.*.varian|integer|min:0',
            'items.*.varian.*.satuan'               => 'nullable|string|max:50',
            'items.*.varian.*.harga'                => 'nullable|integer|min:0',
        ], [
            'tanggal.required'               => 'Tanggal wajib diisi',
            'vendor_id.required'             => 'Vendor wajib dipilih',
            'items.required'                 => 'Minimal 1 item harus diisi',
            'items.*.barang_id.required'     => 'Barang wajib dipilih',
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal menambahkan Purchase Order. Periksa kembali input Anda.');
        }

        // Nomor otomatis jika kosong
        $nomor = $request->nomor ?: $this->generateNomor();

        // Normalisasi & deduplikasi items agar qty bertambah bila duplikat
        [$parents, $childrenByParent] = $this->normalizeItems($request->input('items', []));

        if (empty($parents)) {
            return back()
                ->withInput()
                ->with('error', 'Gagal menambahkan Purchase Order. Tidak ada item dengan qty > 0.');
        }

        try {
            DB::beginTransaction();

            // 1) Header PO
            $po = PurchaseOrder::create([
                'penyedia_id'      => $request->user()?->penyedia_id,
                'nomor'            => $nomor,
                'tanggal'          => $request->tanggal,           // Y-m-d
                'deadline_progress' => $request->deadline_progress,
                'deadline_barang_tiba' => $request->deadline_barang_tiba,  // Y-m-d atau null
                'vendor_id'        => $request->vendor_id,
                'catatan'          => $request->catatan,
                'spesifikasi_tambahan'=>$request->spesifikasi_tambahan ?? "",
            ]);

            // 2) Detail (parent + child)
            foreach ($parents as $p) {
                $parent = $po->barangs()->create([
                    'barang_id'        => $p['barang_id'],
                    'barang_varian_id' => $p['barang_varian_id'] ?? null, // biasanya null utk parent
                    'qty'              => (int) ($p['qty'] ?? 0),
                    'satuan'           => $p['satuan'] ?? null,
                    'harga'            => (int) ($p['harga'] ?? 0),
                    'parent_id'        => null,
                ]);

                // Insert children (jika ada)
                $key = $p['barang_id'];
                if (!empty($childrenByParent[$key])) {
                    foreach ($childrenByParent[$key] as $ch) {
                        $po->barangs()->create([
                            'barang_id'        => $ch['barang_id'],
                            'barang_varian_id' => $ch['barang_varian_id'] ?? null,
                            'qty'              => (int) ($ch['qty'] ?? 0),
                            'satuan'           => $ch['satuan'] ?? null,
                            'harga'            => (int) ($ch['harga'] ?? 0),
                            'parent_id'        => $parent->id,
                        ]);
                    }
                }
            }

            $totalQty = $po->barangs()->whereNull('parent_id')->whereNull('deleted_at')->sum('qty');
            $po->update(['jumlah_qty' => $totalQty]);

            // 3) Upload images (optional, multiple)
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    if (!$file || !$file->isValid()) continue;
                    $path = $file->store('media/purchase_orders', 'public');
                    $po->media()->create([
                        'collection'    => 'purchase_order_images',
                        'disk'          => 'public',
                        'path'          => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type'     => $file->getClientMimeType(),
                        'size'          => $file->getSize(),
                    ]);
                }
            }


            DB::commit();

            return redirect()
                ->route('purchase_orders.index')
                ->with('success', 'Purchase Order "' . $po->nomor . '" berhasil dibuat.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->with('error', 'Gagal menambahkan Purchase Order: ' . $e->getMessage());
        }
    }

    /**
     * Normalisasi & deduplikasi items dari form menjadi:
     *  - $parents: daftar baris parent siap insert (qty parent = sum child jika ada child)
     *  - $childrenByParent[barang_id]: daftar child (varian) siap insert
     *
     * Aturan:
     *  - Parent TANPA varian: group by (barang_id) & (barang_varian_id == null), qty dijumlahkan.
     *  - Parent DENGAN varian: semua child digroup by (barang_id, barang_varian_id), qty dijumlahkan;
     *    qty parent = total qty seluruh child; jika setelah dedup child kosong → parent di-skip.
     *  - Baris qty <= 0 di-skip.
     */
    private function normalizeItems(array $rawItems): array
    {
        $parents = [];                 // keyed by barang_id untuk parent
        $childrenByParent = [];        // $childrenByParent[barang_id] = [child, child, ...]

        // Kumpulkan kandidat parent & child mentah
        foreach ($rawItems as $it) {
            $barangId        = (int) ($it['barang_id'] ?? 0);
            $barangVarianId  = $it['barang_varian_id'] ?? null;
            $qtyParent       = (int) ($it['qty'] ?? 0);
            $satuanParent    = $it['satuan'] ?? null;
            $hargaParent     = (int) ($it['harga'] ?? 0);

            if ($barangId <= 0) {
                continue;
            }

            $hasChildren = !empty($it['varian']) && is_array($it['varian']);

            if ($hasChildren) {
                // Gabungkan child berdasarkan (barang_id, barang_varian_id)
                foreach ($it['varian'] as $ch) {
                    $cBarangId       = (int) ($ch['barang_id'] ?? 0);
                    $cVarianId       = $ch['barang_varian_id'] ?? null;
                    $cQty            = (int) ($ch['qty'] ?? 0);
                    $cSatuan         = $ch['satuan'] ?? null;
                    $cHarga          = (int) ($ch['harga'] ?? 0);

                    if ($cBarangId <= 0 || $cQty <= 0) {
                        continue;
                    }

                    $parentKey = $barangId; // parent per barang induk
                    $childrenByParent[$parentKey] = $childrenByParent[$parentKey] ?? [];

                    // cari existing child dengan varian sama
                    $found = false;
                    foreach ($childrenByParent[$parentKey] as &$ex) {
                        if ((int)$ex['barang_id'] === $cBarangId && ($ex['barang_varian_id'] ?? null) == $cVarianId) {
                            $ex['qty'] += $cQty; // tambah qty duplikat
                            $found = true;
                            break;
                        }
                    }
                    unset($ex);

                    if (!$found) {
                        $childrenByParent[$parentKey][] = [
                            'barang_id'        => $cBarangId,
                            'barang_varian_id' => $cVarianId,
                            'qty'              => $cQty,
                            'satuan'           => $cSatuan,
                            'harga'            => $cHarga,
                        ];
                    }
                }

                // qty parent = SUM anak (bukan dari input parent)
                $sumChild = array_sum(array_map(fn($x) => (int) $x['qty'], $childrenByParent[$barangId] ?? []));
                if ($sumChild > 0) {
                    // parentVarianId dipaksa null; parent mewakili barang induk
                    $parents[$barangId] = [
                        'barang_id'        => $barangId,
                        'barang_varian_id' => null,
                        'qty'              => $sumChild,
                        'satuan'           => $satuanParent, // biasanya sama dengan barang induk
                        'harga'            => $hargaParent,  // optional: harga induk
                    ];
                } else {
                    // Tidak ada anak valid → lewati parent ini
                    unset($parents[$barangId], $childrenByParent[$barangId]);
                }
            } else {
                // Parent TANPA varian: group by barang_id (+ varian null)
                if ($qtyParent <= 0) {
                    continue;
                }

                if (!isset($parents[$barangId])) {
                    $parents[$barangId] = [
                        'barang_id'        => $barangId,
                        'barang_varian_id' => null,
                        'qty'              => $qtyParent,
                        'satuan'           => $satuanParent,
                        'harga'            => $hargaParent,
                    ];
                } else {
                    // barang yang sama diinput berulang → qty ditambahkan
                    $parents[$barangId]['qty'] += $qtyParent;
                }
            }
        }

        // Bersihkan parent yang qty <= 0 (jika ada efek samping)
        $parents = array_values(array_filter($parents, fn($p) => (int)$p['qty'] > 0));

        // Re-index children
        foreach ($childrenByParent as $k => $arr) {
            $childrenByParent[$k] = array_values($arr);
        }

        return [$parents, $childrenByParent];
    }

    /**
     * Fallback generator nomor PO sederhana.
     * Format: PO-YYYYMM-XXXX (running per bulan).
     */





    public function show(string $id)
    {
        try {
            $po = $this->applyPenyediaScope(
                PurchaseOrder::with(['vendor', 'items.barang', 'items.varian', 'creator', 'updater', 'deleter', 'images']),
                Auth::user()
            )->findOrFail($id);

            return view('inbound.purchase_orders.show', compact('po'));
        } catch (\Exception $e) {
            return $e->getMessage();
            return redirect()->route('purchase_orders.index')->with('error', 'PO tidak ditemukan');
        }
    }



    public function edit(string $id)
    {
        try {
            $po = $this->applyPenyediaScope(PurchaseOrder::with([
                'vendor:id,nama_vendor',
                // Ambil semua baris + relasi yang diperlukan
                'items' => function ($q) {
                    $q->with([
                        'barang:id,kode_barang,nama_barang,satuan',
                        'varianBarang:id,barang_id,nama_varian,barcode_varian',
                        'varian' => function ($c) {
                            $c->with(['varianBarang:id,barang_id,nama_varian,barcode_varian']);
                        },
                    ])->orderBy('id');
                },
                'images',
            ]), Auth::user())->findOrFail($id);


            if ($po->is_verified == 1) {
                return redirect()->route('purchase_orders.index')
                    ->with('error', 'Purchase Order Sudah Diverifikasi');
            }

            /**
             * SUSUN $prefillItems SESUAI STRUKTUR FORM:
             * items[idx] => [
             *   barang_id, barang_varian_id (null utk parent), satuan, qty (untuk non-varian),
             *   varian => [ chIdx => [barang_id, barang_varian_id, satuan, qty] ],
             *   __meta => [barang_nama, kode, satuan, has_variants],
             *   __meta_var => [ chIdx => [barcode, label] ] // label = nama_varian
             * ]
             *
             * Catatan:
             * - Kita iterasi hanya baris ROOT (parent_id null). Jika ROOT punya anak (->varian), anggap “has_variants = 1”.
             * - Jika ROOT tidak punya anak dan barang_varian_id null => single (non-varian).
             * - Jika (kasus edge) ROOT punya barang_varian_id terisi, kita treat sebagai single juga (jarang terjadi).
             */
            $prefillItems = [];
            $idx = 0;

            $roots = $po->items->whereNull('parent_id')->values();
            foreach ($roots as $root) {
                $barang = $root->barang; // bisa null kalau data tak konsisten
                $children = $root->varian; // collection anak

                if ($children && $children->count() > 0) {
                    // Punya varian (anak)
                    $parent = [
                        'barang_id'         => $root->barang_id,
                        'barang_varian_id'  => null,
                        'satuan'            => $root->satuan ?: optional($barang)->satuan ?: '-',
                        'qty'               => 0, // akan dihitung otomatis oleh JS dari total anak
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
                        $var = $ch->varianBarang; // BarangVarian
                        $parent['varian'][$chIdx] = [
                            'barang_id'         => $root->barang_id,
                            'barang_varian_id'  => $ch->barang_varian_id,
                            'satuan'            => $ch->satuan ?: optional($barang)->satuan ?: '-',
                            'qty'               => (int) $ch->qty,
                        ];
                        $parent['__meta_var'][$chIdx] = [
                            'barcode' => optional($var)->barcode_varian ?? '-',
                            'label'   => optional($var)->nama_varian ?? '-', // penting: nama_varian
                        ];
                        $chIdx++;
                    }

                    $prefillItems[$idx] = $parent;
                    $idx++;
                } else {
                    // Single (tanpa varian)
                    $prefillItems[$idx] = [
                        'barang_id'         => $root->barang_id,
                        'barang_varian_id'  => null,
                        'satuan'            => $root->satuan ?: optional($barang)->satuan ?: '-',
                        'qty'               => (int) $root->qty,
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

            // Vendor dropdown
            // $vendors = Vendor::orderBy('nama_vendor')->get(['id', 'nama_vendor']);

             $vendors = $this->applyPenyediaScope(Vendor::orderBy('nama_vendor'),request()->user())->get(['id', 'nama_vendor']);
        $barangs = $this->applyPenyediaScope(Barang::orderBy('nama_barang'),request()->user())->get(['id', 'nama_barang', 'satuan']);



            return view('inbound.purchase_orders.edit', [
                'po'           => $po,
                'vendors'      => $vendors,
                'prefillItems' => $prefillItems,
            ]);
        } catch (\Exception $e) {

            // return $e->getMessage();
            return redirect()->route('purchase_orders.index')
                ->with('error', 'Purchase Order tidak ditemukan');
        }
    }





    public function update(Request $request, string $id)
    {
        // Kosong -> null
        if ($request->catatan === '') {
            $request->merge(['catatan' => null]);
        }

        // Ambil PO utk keperluan unique ignore & update header
        $po = $this->applyPenyediaScope(PurchaseOrder::query(), $request->user())->findOrFail($id);


        if ($po->is_verified == 1) {
            return redirect()->route('purchase_orders.index')
                ->with('error', 'Purchase Order Sudah Diverifikasi');
        }


        // VALIDASI
        $validator = Validator::make($request->all(), [
            'nomor'             => [
                'nullable',
                'string',
                'max:190',
                \App\Support\ProyekAktif::unique('purchase_orders', 'nomor')->ignore($po->id),
            ],
            'tanggal'           => 'required|date',
            'deadline_progress'  => 'nullable|date|after_or_equal:tanggal',
            'deadline_barang_tiba'  => 'nullable|date|after_or_equal:tanggal',
            'vendor_id'         => 'required|exists:vendors,id',

            // Parent
            'items'                         => 'required|array|min:1',
            'items.*.barang_id'             => 'required|exists:barangs,id',
            'items.*.barang_varian_id'      => 'nullable|exists:barang_varians,id',
            'items.*.qty'                   => 'nullable|integer|min:0',
            'items.*.satuan'                => 'nullable|string|max:50',
            'items.*.harga'                 => 'nullable|integer|min:0',

            // Children (opsional)
            'items.*.varian'                        => 'nullable|array',
            'items.*.varian.*.barang_id'            => 'required_with:items.*.varian|exists:barangs,id',
            'items.*.varian.*.barang_varian_id'     => 'nullable|exists:barang_varians,id',
            'items.*.varian.*.qty'                  => 'required_with:items.*.varian|integer|min:0',
            'items.*.varian.*.satuan'               => 'nullable|string|max:50',
            'items.*.varian.*.harga'                => 'nullable|integer|min:0',
        ], [
            'tanggal.required'               => 'Tanggal wajib diisi',
            'vendor_id.required'             => 'Vendor wajib dipilih',
            'items.required'                 => 'Minimal 1 item harus diisi',
            'items.*.barang_id.required'     => 'Barang wajib dipilih',
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal mengubah Purchase Order. Periksa kembali input Anda.');
        }

        // Nomor: jika dikosongkan saat edit, pertahankan nomor lama (kalau ada),
        // kalau benar-benar kosong dari awal, generate nomor baru.
        $nomor = $request->filled('nomor')
            ? $request->nomor
            : ($po->nomor ?: $this->generateNomor());

        // Normalisasi input (dedup, filter qty>0), sama spt di store()
        [$parents, $childrenByParent] = $this->normalizeItems($request->input('items', []));

        if (empty($parents)) {
            return back()
                ->withInput()
                ->with('error', 'Gagal mengubah Purchase Order. Tidak ada item dengan qty > 0.');
        }

        try {
            DB::beginTransaction();

            // 1) Update header
            $po->update([
                'nomor'            => $nomor,
                'tanggal'          => $request->tanggal,
                'deadline_progress' => $request->deadline_progress,
                'deadline_barang_tiba' => $request->deadline_barang_tiba,
                'vendor_id'        => $request->vendor_id,
                'catatan'          => $request->catatan,
                'spesifikasi_tambahan'=>$request->spesifikasi_tambahan ?? "",
            ]);

            // 2) Ambil detail lama (parent + anak)
            $existingRoots = $po->barangs()
                ->whereNull('parent_id')
                ->with('varian') // anak-anaknya
                ->get();

            // Index parent lama per barang_id
            $existingByBarang = $existingRoots->keyBy('barang_id');

            // Kumpulan barang_id target (dari input)
            $targetBarangIds = collect($parents)->pluck('barang_id')->map(fn($v) => (int)$v)->unique()->all();

            // 3) Sinkron per barang_id target
            foreach ($parents as $p) {
                $barangId      = (int)$p['barang_id'];
                $targetChildren = $childrenByParent[$barangId] ?? [];
                $hasVariants    = !empty($targetChildren);

                // a) Pastikan parent ada / buat baru
                $parent = $existingByBarang->get($barangId);
                if (!$parent) {
                    $parent = $po->barangs()->create([
                        'barang_id'        => $barangId,
                        'barang_varian_id' => null,
                        'qty'              => 0, // akan diset di bawah
                        'satuan'           => $p['satuan'] ?? null,
                        'harga'            => (int)($p['harga'] ?? 0),
                        'parent_id'        => null,
                    ]);
                    $existingByBarang->put($barangId, $parent);
                } else {
                    // Update meta bila ada input-nya
                    $parent->satuan = $p['satuan'] ?? $parent->satuan;
                    if (array_key_exists('harga', $p)) {
                        $parent->harga = (int)($p['harga'] ?? 0);
                    }
                    $parent->save();
                }

                if ($hasVariants) {
                    // b) MODE VARIAN: sinkron anak satu per satu
                    $existingChildren = $parent->varian()->get()->keyBy('barang_varian_id');

                    $sumQty = 0;
                    foreach ($targetChildren as $ch) {
                        $bvid = $ch['barang_varian_id'] ?? null;
                        if (!$bvid) {
                            continue;
                        }

                        $sumQty += (int)($ch['qty'] ?? 0);

                        $existChild = $existingChildren->get($bvid);
                        if ($existChild) {
                            // Update child lama
                            $existChild->qty    = (int)($ch['qty'] ?? 0);
                            $existChild->satuan = $ch['satuan'] ?? $existChild->satuan;
                            if (array_key_exists('harga', $ch)) {
                                $existChild->harga = (int)($ch['harga'] ?? 0);
                            }
                            $existChild->save();

                            // Tanda: sudah diproses
                            $existingChildren->forget($bvid);
                        } else {
                            // Tambah child baru
                            $po->barangs()->create([
                                'barang_id'        => $barangId,
                                'barang_varian_id' => $bvid,
                                'qty'              => (int)($ch['qty'] ?? 0),
                                'satuan'           => $ch['satuan'] ?? ($parent->satuan ?? null),
                                'harga'            => (int)($ch['harga'] ?? 0),
                                'parent_id'        => $parent->id,
                            ]);
                        }
                    }

                    // Hapus child yang tidak ada di input (satu per satu)
                    foreach ($existingChildren as $leftover) {
                        $leftover->delete(); // soft delete per baris
                    }

                    // Qty parent = total qty anak
                    $parent->qty = $sumQty;
                    $parent->save();
                } else {
                    // c) MODE NON-VARIAN: pastikan anak kosong, lalu update qty parent
                    $existingChildren = $parent->varian()->get();
                    foreach ($existingChildren as $c) {
                        $c->delete(); // soft delete satu per satu
                    }

                    $parent->qty = (int)($p['qty'] ?? 0);
                    $parent->save();
                }
            }

            // 4) Hapus parent yang tidak ada di input (cek dulu, lalu hapus satu per satu)
            foreach ($existingRoots as $root) {
                if (!in_array((int)$root->barang_id, $targetBarangIds, true)) {
                    // Hapus anak-anaknya dulu
                    foreach ($root->varian()->get() as $c) {
                        $c->delete();
                    }
                    // Baru hapus parent
                    $root->delete();
                }
            }


            $totalQty = $po->barangs()->whereNull('parent_id')->whereNull('deleted_at')->sum('qty');
            $po->update(['jumlah_qty' => $totalQty]);

            // 4) Hapus media lama jika diminta
            $deleteIds = array_filter((array) $request->input('delete_media', []), function ($v) {
                return (string)$v !== '';
            });
            if (!empty($deleteIds)) {
                $toDelete = $po->media()->whereIn('id', $deleteIds)->get();
                foreach ($toDelete as $m) {
                    try {
                        if ($m->path) {
                            Storage::disk($m->disk ?: 'public')->delete($m->path);
                        }
                    } catch (\Throwable $e) {
                        // ignore file delete error, continue soft delete record
                    }
                    $m->delete();
                }
            }

            // 5) Append images if uploaded
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    if (!$file || !$file->isValid()) continue;
                    $path = $file->store('media/purchase_orders', 'public');
                    $po->media()->create([
                        'collection'    => 'purchase_order_images',
                        'disk'          => 'public',
                        'path'          => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type'     => $file->getClientMimeType(),
                        'size'          => $file->getSize(),
                    ]);
                }
            }


            DB::commit();

            return redirect()
                ->route('purchase_orders.index')
                ->with('success', 'Purchase Order "' . $po->nomor . '" berhasil diperbarui.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()
                ->withInput()
                ->with('error', 'Gagal mengubah Purchase Order: ' . $e->getMessage());
        }
    }


    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();

            $po = $this->applyPenyediaScope(PurchaseOrder::query(), Auth::user())->findOrFail($id);

            if ($po->is_verified == 1) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Po Sudah diverifikasi',
                    'error' => ''
                ], 500);
            }
            $nomor = $po->nomor;
            $po->deleted_by = auth()->id();
            $po->save();
            $po->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'PO "' . $nomor . '" berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus PO',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function restore(string $id)
    {
        try {
            DB::beginTransaction();
            $po = $this->applyPenyediaScope(PurchaseOrder::withTrashed(), Auth::user())->findOrFail($id);
            $po->restore();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'PO berhasil dipulihkan',
                'data' => $po
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal memulihkan PO',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function forceDelete(string $id)
    {
        try {
            DB::beginTransaction();
            $po = $this->applyPenyediaScope(PurchaseOrder::withTrashed(), Auth::user())->findOrFail($id);
            $po->forceDelete();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'PO berhasil dihapus permanen'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal hapus permanen PO',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function audits(string $id)
    {
        try {
            $po = $this->applyPenyediaScope(PurchaseOrder::query(), Auth::user())->findOrFail($id);
            $audits = $po->audits()->with('user')->orderBy('created_at', 'desc')->get();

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

    private function generateNomor(): string
    {
        // Contoh generator sederhana: PO-YYYYMMDD-XXXX
        $prefix = 'PO-' . now()->format('Ymd') . '-';
        $last = $this->applyPenyediaScope(PurchaseOrder::withTrashed(), Auth::user())
            ->where('nomor', 'like', $prefix . '%')
            ->orderBy('nomor', 'desc')
            ->value('nomor');

        $seq = 1;
        if ($last && preg_match('/-(\d{4})$/', $last, $m)) {
            $seq = (int)$m[1] + 1;
        }
        return $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
    }

    public function ajaxBarangModal(Request $request)
    {
        $request->validate([
            'exclude_barang_ids' => 'nullable|string',
            'exclude_varian_ids' => 'nullable|string',
        ]);
        $excludedBarangIds = collect(explode(',', $request->input('exclude_barang_ids', '') ?? ''))
            ->filter(fn ($id) => ctype_digit($id))->map(fn ($id) => (int) $id)->all();
        $excludedVarianIds = collect(explode(',', $request->input('exclude_varian_ids', '') ?? ''))
            ->filter(fn ($id) => ctype_digit($id))->map(fn ($id) => (int) $id)->all();
        $q = trim($request->get('q', ''));
        $perPage = (int) $request->get('per_page', 10);
        // PO vendor dapat memilih barang tanpa menunggu order sekolah/ekstra order.
        $query = $this->applyPenyediaScope(Barang::with([
            'varians' => fn ($query) => $query->whereNotIn('id', $excludedVarianIds),
        ]), $request->user())
            ->whereNotIn('id', $excludedBarangIds)
            ->when($excludedVarianIds, function ($query) use ($excludedVarianIds) {
                // Induk tetap tersedia selama masih ada varian yang belum dipilih.
                $query->where(function ($query) use ($excludedVarianIds) {
                    $query->whereDoesntHave('varians')
                        ->orWhereHas('varians', fn ($varians) => $varians->whereNotIn('id', $excludedVarianIds));
                });
            })
            ->when($request->filled('kategori_barang_id'), function ($query) use ($request) {
                $query->where('kategori_barang_id', $request->integer('kategori_barang_id'));
            })
            ->when($q, function ($qBuilder) use ($q) {
                $qBuilder->where(function ($search) use ($q) {
                    $search->where('nama_barang', 'like', "%{$q}%")
                        ->orWhere('kode_barang', 'like', "%{$q}%")
                        ->orWhere('barcode_barang', 'like', "%{$q}%");
                });
            })
            ->orderBy('nama_barang');

        $barangs = $query->paginate($perPage);

        // Format response
        $result = $barangs->getCollection()->map(function ($b) {
            return [
                'id'            => $b->id,
                'kode_barang'   => $b->kode_barang,
                'barcode_barang' => $b->barcode_barang,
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

    public function ajaxLookupBarcode(Request $r)
    {
        $barcode = trim($r->query('barcode', ''));

        // Coba cocokkan ke varian dulu
        $var = BarangVarian::with('barang')
            ->where('barcode_varian', $barcode)
            ->whereHas('barang', fn ($q) => $this->applyPenyediaScope($q, $r->user()))
            ->first();
        if ($var) {
            return response()->json([
                'type'   => 'varian',
                'barang' => ['id' => $var->barang->id, 'kode_barang' => $var->barang->kode_barang, 'barcode_barang' => $var->barang->barcode_barang, 'nama_barang' => $var->barang->nama_barang, 'satuan' => $var->barang->satuan, 'harga_beli' => $var->barang->harga_beli ?? 0],
                'varian' => ['id' => $var->id, 'barcode_varian' => $var->barcode_varian, 'label' => $var->nama_varian],
            ]);
        }

        // Jika tidak ada, coba ke barang
        $b = $this->applyPenyediaScope(Barang::query(), $r->user())
            ->where(function ($q) use ($barcode) {
                $q->where('barcode_barang', $barcode)
                    ->orWhere('kode_barang', $barcode);
            })
            ->first();
        if ($b) {
            return response()->json([
                'type'   => 'barang',
                'barang' => ['id' => $b->id, 'kode_barang' => $b->kode_barang, 'barcode_barang' => $b->barcode_barang, 'nama_barang' => $b->nama_barang, 'satuan' => $b->satuan, 'harga_beli' => $b->harga_beli ?? 0],
                'has_variants' => $b->varians()->exists(),
            ]);
        }
        return response()->json(['message' => 'not found'], 404);
    }

    public function ajaxVarians(Barang $barang)
    {
        return $barang->varians()->get(['id', 'barcode_varian as barcode_varian', 'nama_varian as label']);
    }

    public function verify(Request $request, string $id)
    {
        DB::beginTransaction();
        try {

            $po = $this->applyPenyediaScope(PurchaseOrder::query(), Auth::user())->findOrFail($id);

            if ($po->is_verified) {
                return response()->json([
                    'ok' => false,
                    'message' => 'PO sudah diverifikasi.',
                ], 422);
            }

            // OPTIONAL: cegah verifikasi jika soft-deleted
            if (!is_null($po->deleted_at)) {
                return response()->json([
                    'ok' => false,
                    'message' => 'PO sudah dihapus. Tidak bisa diverifikasi.',
                ], 422);
            }

            $po->is_verified  = true;
            $po->verified_by  = Auth::id();
            $po->verified_at  = now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'));
            // reset data unverify sebelumnya jika ada
            $po->unverified_at = null;
            $po->unverified_by = null;
            $po->unverified_reason = null;

            $po->status_keterangan = 'Belum Selesai';

            $po->warna = $this->computeRowClass($po); // auto isi warna





            $po->save();



            DB::commit();

            ReportStokPosView::generate();

            return response()->json([
                'ok' => true,
                'message' => 'PO berhasil diverifikasi.',
                'data' => [
                    'is_verified' => (bool) $po->is_verified,
                    'verified_by' => optional($po->verifier)->name ?? null,
                    'verified_at' => Carbon::parse($po->verified_at)->timezone(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->translatedFormat('d/m/Y H:i') . ' WIB',
                    'row_class'   => $this->computeRowClass($po),
                ],
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function printPdf(string $id)
    {

        // return  "A";
         $po = $this->applyPenyediaScope(PurchaseOrder::with(['vendor', 'items.barang.spesifikasis.media', 'items.varian', 'images']), Auth::user())
            ->findOrFail($id);

        $pdf = Pdf::loadView('inbound.purchase_orders.pdf', compact('po'))
            ->setPaper('A4', 'portrait');

        $filename = 'PO-' . ($po->nomor ?: $po->id) . '.pdf';
        return $pdf->stream($filename);
    }

    /**
     * Batalkan verifikasi (AJAX).
     * POST /purchase-orders/{id}/unverify
     * - hanya jika BELUM selesai
     */
    public function unverify(Request $request, string $id)
    {
        try {
            $po = $this->applyPenyediaScope(PurchaseOrder::query(), Auth::user())->findOrFail($id);

            if (!$po->is_verified) {
                return response()->json([
                    'ok' => false,
                    'message' => 'PO belum diverifikasi.',
                ], 422);
            }

            if ($po->is_selesai) {
                return response()->json([
                    'ok' => false,
                    'message' => 'PO sudah selesai. Tidak bisa batalkan verifikasi.',
                ], 422);
            }

            $validator = Validator::make($request->all(), [
                'reason' => 'nullable|string|max:2000',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Validasi gagal.',
                    'errors'  => $validator->errors(),
                ], 422);
            }

            $po->is_verified = false;
            $po->unverified_by = Auth::id();
            $po->unverified_at = now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'));
            $po->unverified_reason = $request->reason ?? null;

            // kosongkan data verifikasi agar akurat historinya
            $po->verified_by = null;
            $po->verified_at = null;

            $po->status_keterangan = 'Belum Verifikasi';

            $po->warna = $this->computeRowClass($po); // auto isi warna

            $po->save();


            ReportStokPosView::generate();

            return response()->json([
                'ok' => true,
                'message' => 'Verifikasi PO dibatalkan.',
                'data' => [
                    'is_verified' => (bool) $po->is_verified,
                    'unverified_by' => optional($po->unverifier)->name ?? null,
                    'unverified_at' => Carbon::parse($po->unverified_at)->timezone(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->translatedFormat('d/m/Y H:i') . ' WIB',
                    'row_class'     => $this->computeRowClass($po),
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper: kelas baris untuk index pewarnaan.
     * - Belum verifikasi => kuning
     * - Sudah verifikasi & belum selesai & lewat jatuh tempo => pink
     * - Sudah verifikasi & sudah selesai => putih (kelas default/empty)
     */
    protected function computeRowClass(PurchaseOrder $po): string
    {
        $now = Carbon::now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->startOfDay();
        $deadline = $po->deadline_progress ? Carbon::parse($po->deadline_progress)->startOfDay() : null;

        if (!$po->is_verified) {
            // kuning
            return 'row-warning'; // Anda map ini ke warna kuning di CSS
        }

        if ($po->is_verified && !$po->is_selesai && $deadline && $deadline->lt($now)) {
            // pink (lewat jatuh tempo & belum selesai)
            return 'row-pink'; // Anda map ini ke warna pink di CSS
        }

        // putih / default
        return '';
    }

    // Hasil cetak barcode
    public function barcode(string $id)
    {
        $barang = $this->applyPenyediaScope(Barang::query(), Auth::user())->findOrFail($id);
        $widthMm = max(10, (int) request('width_mm', 50));
        $heightMm = max(10, (int) request('height_mm', 20));
        $perRow = max(1, (int) request('per_row', 2));
        $copies = max(1, (int) request('copies', $perRow * 1));
        $gapMm = max(0, (int) request('gap_mm', 0));
        $marginMm = max(0, (int) request('margin_mm', 0));

        $qrData = $barang->kode_barang ?: ($barang->barcode_barang ?: (string) $barang->id);
        $qrSizePx = (int) round(min($widthMm, $heightMm) * 3.78 * 0.6); // ~60% area
        if ($qrSizePx < 60) $qrSizePx = 60;
        $qrPng = QrCode::format('png')->size($qrSizePx)->margin(0)->generate($qrData);
        $qrDataUri = 'data:image/png;base64,' . base64_encode($qrPng);

        $filename = 'BARCODE-' . ($barang->kode_barang ?: $barang->id) . '.pdf';

        // Hitung ukuran kertas dinamis (1 page = 1 baris)
        // $cols = max(1, (int) $perRow);
        $cols = max(1, (int) $perRow);


        // Hanya hitung gap di antara kolom (cols - 1), tanpa gap di luar
        // $pageWidthMm = ($cols * $widthMm) + (($cols - 1) * $gapMm) + (2 * $marginMm) + 1; // +1mm buffer
        $pageWidthMm = ($cols * $widthMm) + (($cols - 1) * $gapMm) + (2 * $marginMm) + 1;


        // $pageHeightMm = $heightMm + (2 * $marginMm) + 1; // +1mm buffer
        $pageHeightMm = $heightMm + (2 * $marginMm) + 3; // +2mm buffer lebih besar



        // Hitung ukuran kertas dinamis (1 page = 1 baris)
        // $cols = max(1, (int) $perRow);
        // Table with border-spacing adds gap on both outer sides horizontally
        // $pageWidthMm = ($cols * $widthMm) + (($cols - 1) * $gapMm) + (2 * $gapMm) + (2 * $marginMm);
        // $pageHeightMm = $heightMm + (2 * $marginMm) + 0.2; // small fudge to avoid overflow rounding
        // $pt = 72 / 25.4; // mm -> pt
        // $paper = [0, 0, $pageWidthMm * $pt, $pageHeightMm * $pt];

        $pt = 72 / 25.4; // mm -> pt
        $paper = [0, 0, $pageWidthMm * $pt, $pageHeightMm * $pt];

        ////////////////////////////

        // Generate QR codes untuk semua barang

        $barangs = Barang::join('purchase_order_barangs','purchase_order_barangs.barang_id','barangs.id')
        ->whereNull('purchase_order_barangs.parent_id')
        ->where('purchase_order_barangs.purchase_order_id',$id)
        ->select('barangs.id','barangs.nama_barang','barangs.kode_barang','barangs.barcode_barang','purchase_order_barangs.qty')->get();
        $qrDataUris = [];
        foreach ($barangs as $barang) {
            $codeText = $barang->kode_barang ?? ($barang->barcode_barang ?? $barang->id);
            $qrCode = QrCode::format('png')
                ->size(200)
                ->margin(1)
                ->generate($codeText);
            $qrDataUris[$barang->id] = 'data:image/png;base64,' . base64_encode($qrCode);
        }


        // resources\views\inbound\purchase_orders\barcode.blade.php


        $pdf = Pdf::loadView('inbound.purchase_orders.barcode', [
            'barangs' => $barangs,
            'qrDataUris' => $qrDataUris,
            'qr' => $qrDataUri,
            'widthMm' => $widthMm,
            'heightMm' => $heightMm,
            'perRow' => $perRow,
            'copies' => $copies,
            'gapMm' => $gapMm,
            'marginMm' => $marginMm,
        ])
            ->setPaper($paper)
            ->setOptions([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => true,
            ]);
        return $pdf->stream($filename);





        // return view('master.barang.barcode', [
        //     'barang' => $barang,
        //     'qr' => $qrDataUri,
        //     'widthMm' => $widthMm,
        //     'heightMm' => $heightMm,
        //     'perRow' => $perRow,
        //     'copies' => $copies,
        //     'gapMm' => $gapMm,
        //     'marginMm' => $marginMm,
        // ]);


        // $pdf = Pdf::loadView('master.barang.barcode', [
        //     'barang' => $barang,
        //     'qr' => $qrDataUri,
        //     'widthMm' => $widthMm,
        //     'heightMm' => $heightMm,
        //     'perRow' => $perRow,
        //     'copies' => $copies,
        //     'gapMm' => $gapMm,
        //     'marginMm' => $marginMm,
        // ])
        //     ->setPaper($paper)
        //     ->setOptions([
        //         'isRemoteEnabled' => true,
        //         'isHtml5ParserEnabled' => true,
        //         'isPhpEnabled' => true,
        //     ]);
        // return $pdf->stream($filename);
    }


}
