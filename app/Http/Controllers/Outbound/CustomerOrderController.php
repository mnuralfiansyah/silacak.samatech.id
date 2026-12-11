<?php

namespace App\Http\Controllers\Outbound;

use App\Exports\CustomerOrdersExport;
use App\Exports\CustomerOrderTemplateExport;
use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderBarang;
use App\Models\CustomerOrderSiswa;
use App\Models\EkstraOrder;
use App\Models\KategoriBarang;
use App\Models\SuratJalanCustomer;
use App\Services\RincianBastService;
use Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class CustomerOrderController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.customer_orders')->only(['index', 'show', 'export']);
        $this->middleware('permission:create.customer_orders')->only(['create', 'store']);
        $this->middleware('permission:edit.customer_orders')->only(['edit', 'update', 'completeDelivery']);
        $this->middleware('permission:delete.customer_orders')->only(['destroy', 'forceDelete', 'restore']);
    }

    public function index(Request $request)
    {
        $this->buangParameterArray($request);
        // per_page minus membuat kueri "offset tanpa limit" (error 500); nol atau minus pakai bawaan.
        // Tidak ada batas atas: per_page besar lewat URL tetap dipakai untuk melihat semua order.
        $perPage = (int) $request->get('per_page', 10);
        $perPage = $perPage >= 1 ? $perPage : 10;
        $query = $this->buildIndexQuery($request);

        $customer_orders = $query->paginate($perPage)->withQueryString();
        // Status order proyek rakitan dihitung sekaligus untuk satu halaman, bukan per baris.
        app(\App\Services\StatusOrderRakitanService::class)->isiStatus($customer_orders->getCollection());

        return view('outbound.customer_orders.index', compact('customer_orders'));
    }

    public function export(Request $request)
    {
        $this->buangParameterArray($request);
        $query = $this->buildIndexQuery($request);

        return Excel::download(
            new CustomerOrdersExport($query),
            'sekolah_orders.xlsx'
        );
    }

    /**
     * Filter daftar order yang diubah tangan jadi array (?search[]=x) dibuang dari request,
     * supaya query dan view (yang mencetak request('search')) tidak error 500. Nilai teks biasa
     * tidak berubah.
     */
    private function buangParameterArray(Request $request): void
    {
        foreach (['search', 'date_from', 'date_to', 'is_verified', 'jenis_sekolah', 'sort_by', 'sort_order', 'per_page', 'page'] as $kunci) {
            if (is_array($request->query($kunci))) {
                $request->query->remove($kunci);
            }
        }
    }

    private function buildIndexQuery(Request $request)
    {
        $query = $this->applyPenyediaScope(CustomerOrder::query(), $request->user());
        $query->with(['customer', 'sekolahVerifier'])->withCount([
            'pengeluarans as sorting_pengeluarans_count' => fn ($query) => $query
                ->whereHas('barangs', fn ($itemQuery) => $itemQuery->where('qty', '>', 0)),
            'suratJalanCustomers as active_surat_jalan_count',
        ]);

        if ($request->filled('search')) {
            $s = trim($request->string('search'));
            $query->where(function ($q) use ($s) {
                $q->where('nomor', 'like', "%{$s}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('nama_customer', 'like', "%{$s}%"));
            });
        }
        if ($request->filled('date_from')) {
            $query->whereDate('tanggal', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('tanggal', '<=', $request->date_to);
        }
        if ($request->has('is_verified') && $request->is_verified != '') {
            $query->where('is_verified', (bool) $request->boolean('is_verified'));
        }

        if ($request->has('jenis_sekolah') && $request->jenis_sekolah != '') {
            // $query->where('jenis_sekolah', (bool)$request->boolean('jenis_sekolah'));
            $query->whereHas('customer', fn ($c) => $c->where('jenis_sekolah', $request->jenis_sekolah));
        }

        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $allowed = ['nomor', 'tanggal', 'tanggal_deadline', 'created_at'];
        if (! in_array($sortBy, $allowed, true)) {
            $sortBy = 'created_at';
        }
        $sortOrder = strtolower($sortOrder) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortOrder);

        return $query;
    }

    /**
     * Download template import Customer Order (dengan sheet referensi customer & barang).
     */
    public function template(Request $request)
    {
        return (new CustomerOrderTemplateExport($request->user()))
            ->download('template_customer_order.xlsx');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $customers = $this->applyPenyediaScope(Customer::orderBy('nama_customer'), request()->user())->get(['id', 'nama_customer']);

        return view('outbound.customer_orders.create', compact('customers'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->mergeJsonItems($request);
        if ($request->catatan === '') {
            $request->merge(['catatan' => null]);
        }
        $validator = Validator::make($request->all(), [
            'items_json' => 'nullable|json',
            'nomor' => ['nullable', 'string', 'max:190', \App\Support\ProyekAktif::unique('customer_orders', 'nomor')],
            'tanggal' => 'required|date',
            'tanggal_deadline' => 'nullable|date|after_or_equal:tanggal',
            'customer_id' => 'required|exists:customers,id',
            'jumlah_pria' => 'nullable|integer|min:0',
            'jumlah_wanita' => 'nullable|integer|min:0',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barangs,id',
            'items.*.barang_varian_id' => 'nullable|exists:barang_varians,id',
            'items.*.qty' => 'nullable|integer|min:0',
            'items.*.satuan' => 'nullable|string|max:50',
            'items.*.harga' => 'nullable|integer|min:0',
            'items.*.varian' => 'nullable|array',
            'items.*.varian.*.barang_id' => 'required_with:items.*.varian|exists:barangs,id',
            'items.*.varian.*.barang_varian_id' => 'nullable|exists:barang_varians,id',
            'items.*.varian.*.qty' => 'required_with:items.*.varian|integer|min:0',
            'items.*.varian.*.satuan' => 'nullable|string|max:50',
            'items.*.varian.*.harga' => 'nullable|integer|min:0',
        ], [
            'tanggal.required' => 'Tanggal wajib diisi',
            'customer_id.required' => 'Customer wajib dipilih',
            'items.required' => 'Minimal 1 item harus diisi',
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput()->with('error', 'Gagal menambahkan Customer Order.');
        }

        $nomor = $request->nomor ?: $this->generateNomor('CO');
        $studentTotals = $this->studentTotalsFromRequest($request);
        [$parents, $childrenByParent] = $this->normalizeItems($request->input('items', []));
        if (empty($parents)) {
            return back()->withInput()->with('error', 'Tidak ada item dengan qty > 0.');
        }

        try {
            DB::beginTransaction();
            $co = CustomerOrder::create([
                'nomor' => $nomor,
                'tanggal' => $request->tanggal,
                'tanggal_deadline' => $request->tanggal_deadline,
                'customer_id' => $request->customer_id,
                'catatan' => $request->catatan,
                'jumlah_pria' => $studentTotals['jumlah_pria'],
                'jumlah_wanita' => $studentTotals['jumlah_wanita'],
                'jumlah_siswa' => $studentTotals['jumlah_siswa'],
            ]);

            $co->update([
                'penyedia_id' => $request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null),
            ]);

            foreach ($parents as $p) {
                $parent = $co->barangs()->create([
                    'barang_id' => $p['barang_id'],
                    'barang_varian_id' => null,
                    'qty' => (int) ($p['qty'] ?? 0),
                    'satuan' => $p['satuan'] ?? null,
                    'harga' => (int) ($p['harga'] ?? 0),
                    'parent_id' => null,
                ]);
                foreach (($childrenByParent[$p['barang_id']] ?? []) as $ch) {
                    $co->barangs()->create([
                        'barang_id' => $ch['barang_id'],
                        'barang_varian_id' => $ch['barang_varian_id'] ?? null,
                        'qty' => (int) ($ch['qty'] ?? 0),
                        'satuan' => $ch['satuan'] ?? $p['satuan'] ?? null,
                        'harga' => (int) ($ch['harga'] ?? 0),
                        'parent_id' => $parent->id,
                    ]);
                }
            }
            $totalQty = $co->barangs()->whereNull('parent_id')->whereNull('deleted_at')->sum('qty');
            $co->update(['jumlah_qty' => $totalQty]);
            DB::commit();

            return redirect()->route('customer_orders.index')->with('success', 'Customer Order "'.$co->nomor.'" berhasil dibuat.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Gagal menambahkan Customer Order: '.$e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $co = CustomerOrder::with([
            'customer',
            'sekolahVerifier',
            'finisher',
            'deliveryCompleter',
            'completionPhotos',
            'completionPdfs',
            'items.barang',
            'items.varian',
            'items.varianBarang',
        ])->withCount([
            'pengeluarans as verified_pengeluarans_count' => fn ($query) => $query->where('is_verified', true),
            'pengeluarans as sorting_pengeluarans_count' => fn ($query) => $query
                ->whereHas('barangs', fn ($itemQuery) => $itemQuery->where('qty', '>', 0)),
            'suratJalanCustomers as active_surat_jalan_count',
        ])->findOrFail($id);
        //  return $co;

        [
            'pria' => $jumlah_pria,
            'wanita' => $jumlah_wanita,
            'total' => $jumlah_siswa,
        ] = $this->calculateGenderTotals($co);

        $categorySummaries = $this->buildCategorySummaries($co);


        $data_siswas = CustomerOrderSiswa::where('customer_order_siswas.customer_order_id',$co->id)
        ->join('siswas','siswas.id','customer_order_siswas.siswa_id')
        ->select('siswas.jenis_kelamin','siswas.tingkat_kelas','siswas.nama as nama_siswa','customer_order_siswas.*')
        ->get();

        return view('outbound.customer_orders.show', compact(
            'co',
            'data_siswas',
            'jumlah_pria',
            'jumlah_wanita',
            'jumlah_siswa',
            'categorySummaries'
        ));
    }

    public function printPdf(Request $request, string $id)
    {
        $co = $this->applyPenyediaScope(
            CustomerOrder::with([
                'customer.kota',
                'customer.kecamatan',
                'items.barang',
                'items.varian',
                'items.varianBarang',
            ]),
            Auth::user()
        )->findOrFail($id);

        $categorySummaries = $this->buildCategorySummaries($co);
        $categoryFilterApplied = $request->query->has('categories');
        $selectedCategoryKeys = collect(explode(',', (string) $request->query('categories', '')))
            ->map(fn ($key) => trim($key))
            ->filter(fn ($key) => $key === 'uncategorized' || ctype_digit($key))
            ->unique()
            ->values();

        $sortedItems = $co->items->sortBy(function ($item) {
            return $item->barang->nama_barang ?? '';
        })->values();

        if ($categoryFilterApplied) {
            $selectedLookup = $selectedCategoryKeys->flip();
            $selectedParents = $sortedItems
                ->whereNull('parent_id')
                ->filter(function ($item) use ($selectedLookup) {
                    $categoryId = optional($item->barang)->kategori_barang_id;
                    $categoryKey = $categoryId ? (string) $categoryId : 'uncategorized';

                    return $selectedLookup->has($categoryKey);
                });
            $selectedParentIds = $selectedParents->pluck('id')->flip();
            $sortedItems = $sortedItems->filter(function ($item) use ($selectedParentIds) {
                return $item->parent_id === null
                    ? $selectedParentIds->has($item->id)
                    : $selectedParentIds->has($item->parent_id);
            })->values();
        }

        $co->setRelation('items', $sortedItems);
        $selectedCategoryLabels = $categorySummaries
            ->filter(fn ($category) => ! $categoryFilterApplied || $selectedCategoryKeys->contains($category['key']))
            ->pluck('name')
            ->values();

        // $co->each(function ($order) {
        //     $order->setRelation('items', $order->items->sortBy('barang.nama_barang'));
        // });

        [
            'pria' => $jumlah_pria,
            'wanita' => $jumlah_wanita,
            'total' => $jumlah_siswa,
        ] = $this->calculateGenderTotals($co);

        $pdf = Pdf::loadView('outbound.customer_orders.pdf', compact(
            'co',
            'jumlah_pria',
            'jumlah_wanita',
            'jumlah_siswa',
            'selectedCategoryLabels',
            'categoryFilterApplied'
        ))
            ->setPaper('A4', 'portrait')
            ->setOptions([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => true,
            ]);

        $filename = 'CO-'.($co->nomor ?: $co->id).'.pdf';

        return $pdf->stream($filename);
    }

    /**
     * Cetak BAST (Berita Acara Serah Terima Barang) satu order sekolah, rinciannya per
     * kategori barang yang dipesan. Isinya sama dengan BAST yang dicetak dari surat jalan.
     */
    public function printBast(string $id, RincianBastService $rincianBast)
    {
        $co = $this->applyPenyediaScope(
            CustomerOrder::with([
                'customer' => fn ($query) => $query->withTrashed(),
                'barangs',
            ]),
            Auth::user()
        )->findOrFail($id);

        try {
            // Penerima (kepala sekolah) diambil dari surat jalan terbaru order ini bila sudah
            // diisi, sama seperti BAST dari surat jalan; selain itu dari data sekolah.
            $sj = new SuratJalanCustomer();
            $sj->nama_kepala_sekolah = SuratJalanCustomer::query()
                ->where('customer_order_id', $co->id)
                ->whereNotNull('nama_kepala_sekolah')
                ->where('nama_kepala_sekolah', '!=', '')
                ->latest('id')
                ->value('nama_kepala_sekolah');
            $sj->setRelation('customer', $co->customer);
            $sj->setRelation('customerOrder', $co);

            [$isiPdf] = $rincianBast->renderPdf([
                'sj' => $sj,
                'rincianBast' => $rincianBast->dariOrder($co),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('customer_orders.index')
                ->with('error', 'BAST gagal dicetak. Silakan coba lagi atau hubungi admin.');
        }

        $namaSekolah = (string) (optional($co->customer)->nama_customer ?: $co->nama_customer);
        $filename = 'BAST-' . (Str::slug($namaSekolah) ?: $co->id) . '.pdf';

        return response($isiPdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    private function buildCategorySummaries(CustomerOrder $co)
    {
        $parents = $co->items->whereNull('parent_id')->values();
        $childrenByParent = $co->items->whereNotNull('parent_id')->groupBy('parent_id');
        $categoryIds = $parents
            ->pluck('barang.kategori_barang_id')
            ->filter()
            ->unique()
            ->values();
        $categories = $this->applyPenyediaScope(
            KategoriBarang::whereIn('id', $categoryIds),
            request()->user()
        )->get(['id', 'nama_kategori_barang', 'icon', 'class'])->keyBy('id');

        return $parents
            ->groupBy(function ($item) {
                return optional($item->barang)->kategori_barang_id ?: 'uncategorized';
            })
            ->map(function ($items, $key) use ($categories, $childrenByParent) {
                $category = $key === 'uncategorized' ? null : $categories->get((int) $key);
                $qty = $items->sum(function ($item) use ($childrenByParent) {
                    $children = $childrenByParent->get($item->id, collect());

                    return $children->isNotEmpty() ? $children->sum('qty') : (int) $item->qty;
                });

                return [
                    'key' => (string) $key,
                    'name' => $category?->nama_kategori_barang ?: 'Tanpa Kategori',
                    'icon' => $category?->icon ?: 'fas fa-box',
                    'class' => $category?->class ?: 'chip-default',
                    'qty' => (int) $qty,
                ];
            })
            ->values();
    }

    private function calculateGenderTotals(CustomerOrder $co): array
    {
        $parents = $co->items->whereNull('parent_id')->values();
        $childrenByParent = $co->items->whereNotNull('parent_id')->groupBy('parent_id');
        $totals = [
            'pria' => 0,
            'wanita' => 0,
        ];

        foreach ($parents as $item) {
            $gender = strtolower(trim((string) optional($item->barang)->gender));
            if (! array_key_exists($gender, $totals)) {
                continue;
            }

            $children = $childrenByParent->get($item->id, collect());
            $qty = $children->isNotEmpty()
                ? (int) $children->sum('qty')
                : (int) $item->qty;
            $totals[$gender] += $qty;
        }

        $totals['total'] = $totals['pria'] + $totals['wanita'];

        return $totals;
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $co = CustomerOrder::with(['customer', 'items' => function ($q) {
            $q->with(['barang:id,kode_barang,barcode_barang,nama_barang,satuan', 'varianBarang:id,barang_id,nama_varian,barcode_varian', 'varian.varianBarang:id,barang_id,nama_varian,barcode_varian'])->orderBy('id');
        }])->findOrFail($id);

        // Prefill items structure similar to Receiving edit
        $prefillItems = [];
        $idx = 0;
        $roots = $co->items->whereNull('parent_id')->values();
        foreach ($roots as $root) {
            $barang = $root->barang;
            $children = $root->varian;
            if ($children && $children->count() > 0) {
                $parent = [
                    'barang_id' => $root->barang_id,
                    'barang_varian_id' => null,
                    'satuan' => $root->satuan ?: optional($barang)->satuan ?: '-',
                    'qty' => 0,
                    'varian' => [],
                    '__meta' => [
                        'barang_nama' => optional($barang)->nama_barang ?? '-',
                        'kode' => optional($barang)->kode_barang ?? '-',
                        'barcode' => optional($barang)->barcode_barang ?? '',
                        'satuan' => optional($barang)->satuan ?? ($root->satuan ?? '-'),
                        'has_variants' => 1,
                    ],
                    '__meta_var' => [],
                ];
                $chIdx = 0;
                foreach ($children as $ch) {
                    $var = $ch->varianBarang;
                    $parent['varian'][$chIdx] = [
                        'barang_id' => $root->barang_id,
                        'barang_varian_id' => $ch->barang_varian_id,
                        'satuan' => $ch->satuan ?: optional($barang)->satuan ?: '-',
                        'qty' => (int) $ch->qty,
                    ];
                    $parent['__meta_var'][$chIdx] = ['barcode' => optional($var)->barcode_varian ?? '-', 'label' => optional($var)->nama_varian ?? '-'];
                    $chIdx++;
                }
                $prefillItems[$idx] = $parent;
                $idx++;
            } else {
                $prefillItems[$idx] = [
                    'barang_id' => $root->barang_id,
                    'barang_varian_id' => null,
                    'satuan' => $root->satuan ?: optional($barang)->satuan ?: '-',
                    'qty' => (int) $root->qty,
                    '__meta' => [
                        'barang_nama' => optional($barang)->nama_barang ?? '-',
                        'kode' => optional($barang)->kode_barang ?? '-',
                        'barcode' => optional($barang)->barcode_barang ?? '',
                        'satuan' => optional($barang)->satuan ?? ($root->satuan ?? '-'),
                        'has_variants' => 0,
                    ],
                ];
                $idx++;
            }
        }
        $customers = $this->applyPenyediaScope(Customer::query())->orderBy('nama_customer')->get(['id', 'nama_customer']);

        return view('outbound.customer_orders.edit', compact('co', 'customers', 'prefillItems'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $co = CustomerOrder::findOrFail($id);
        $this->mergeJsonItems($request);
        if ($request->catatan === '') {
            $request->merge(['catatan' => null]);
        }
        $validator = Validator::make($request->all(), [
            'items_json' => 'nullable|json',
            'nomor' => ['nullable', 'string', 'max:190', \App\Support\ProyekAktif::unique('customer_orders', 'nomor')->ignore($co->id)],
            'tanggal' => 'required|date',
            'tanggal_deadline' => 'nullable|date|after_or_equal:tanggal',
            'customer_id' => 'required|exists:customers,id',
            'jumlah_pria' => 'nullable|integer|min:0',
            'jumlah_wanita' => 'nullable|integer|min:0',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barangs,id',
            'items.*.barang_varian_id' => 'nullable|exists:barang_varians,id',
            'items.*.qty' => 'nullable|integer|min:0',
            'items.*.satuan' => 'nullable|string|max:50',
            'items.*.harga' => 'nullable|integer|min:0',
            'items.*.varian' => 'nullable|array',
            'items.*.varian.*.barang_id' => 'required_with:items.*.varian|exists:barangs,id',
            'items.*.varian.*.barang_varian_id' => 'nullable|exists:barang_varians,id',
            'items.*.varian.*.qty' => 'required_with:items.*.varian|integer|min:0',
            'items.*.varian.*.satuan' => 'nullable|string|max:50',
            'items.*.varian.*.harga' => 'nullable|integer|min:0',
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput()->with('error', 'Gagal mengubah Customer Order.');
        }

        $studentTotals = $this->studentTotalsFromRequest($request);
        [$parents, $childrenByParent] = $this->normalizeItems($request->input('items', []));
        if (empty($parents)) {
            return back()->withInput()->with('error', 'Tidak ada item dengan qty > 0.');
        }

        try {
            DB::beginTransaction();
            $co->update([
                'nomor' => $request->nomor ?: $co->nomor,
                'tanggal' => $request->tanggal,
                'tanggal_deadline' => $request->tanggal_deadline,
                'customer_id' => $request->customer_id,
                'catatan' => $request->catatan,
                'jumlah_pria' => $studentTotals['jumlah_pria'],
                'jumlah_wanita' => $studentTotals['jumlah_wanita'],
                'jumlah_siswa' => $studentTotals['jumlah_siswa'],
                'is_verified_sekolah' => false,
                'verified_sekolah_at' => null,
                'verified_sekolah_by' => null,
                'catatan_verifikasi_sekolah' => null,
            ]);
            $co->items()->update(['catatan_verifikasi_sekolah' => null]);

            $existingRoots = $co->barangs()->whereNull('parent_id')->with('varian')->get();
            $existingByBarang = $existingRoots->keyBy('barang_id');
            $targetBarangIds = collect($parents)->pluck('barang_id')->map(fn ($v) => (int) $v)->unique()->all();

            foreach ($parents as $p) {
                $barangId = (int) $p['barang_id'];
                $targetChildren = $childrenByParent[$barangId] ?? [];
                $hasVariants = ! empty($targetChildren);
                $parent = $existingByBarang->get($barangId);
                if (! $parent) {
                    $parent = $co->barangs()->create(['barang_id' => $barangId, 'qty' => 0, 'satuan' => $p['satuan'] ?? null, 'harga' => (int) ($p['harga'] ?? 0), 'parent_id' => null]);
                    $parent->setRelation('varian', collect());
                    $existingByBarang->put($barangId, $parent);
                } else {
                    $parent->satuan = $p['satuan'] ?? $parent->satuan;
                    if (array_key_exists('harga', $p)) {
                        $parent->harga = (int) ($p['harga'] ?? 0);
                    }
                    $parent->save();
                }
                if ($hasVariants) {
                    $existingChildren = $parent->varian->keyBy('barang_varian_id');
                    $sum = 0;
                    foreach ($targetChildren as $ch) {
                        $bvid = $ch['barang_varian_id'] ?? null;
                        if (! $bvid) {
                            continue;
                        }
                        $sum += (int) ($ch['qty'] ?? 0);
                        $exist = $existingChildren->get($bvid);
                        if ($exist) {
                            $exist->qty = (int) ($ch['qty'] ?? 0);
                            $exist->satuan = $ch['satuan'] ?? $exist->satuan;
                            if (array_key_exists('harga', $ch)) {
                                $exist->harga = (int) ($ch['harga'] ?? 0);
                            }
                            $exist->save();
                            $existingChildren->forget($bvid);
                        } else {
                            $co->barangs()->create(['barang_id' => $barangId, 'barang_varian_id' => $bvid, 'qty' => (int) ($ch['qty'] ?? 0), 'satuan' => $ch['satuan'] ?? ($parent->satuan ?? null), 'harga' => (int) ($ch['harga'] ?? 0), 'parent_id' => $parent->id]);
                        }
                    }
                    foreach ($existingChildren as $left) {
                        $left->delete();
                    }
                    $parent->qty = $sum;
                    $parent->save();
                } else {
                    foreach ($parent->varian as $c) {
                        $c->delete();
                    }
                    $parent->qty = (int) ($p['qty'] ?? 0);
                    $parent->save();
                }
            }
            foreach ($existingRoots as $root) {
                if (! in_array((int) $root->barang_id, $targetBarangIds, true)) {
                    foreach ($root->varian as $c) {
                        $c->delete();
                    }
                    $root->delete();
                }
            }
            $totalQty = $co->barangs()->whereNull('parent_id')->whereNull('deleted_at')->sum('qty');
            $co->update(['jumlah_qty' => $totalQty]);
            DB::commit();

            return redirect()->route('customer_orders.index')->with('success', 'Customer Order "'.$co->nomor.'" berhasil diperbarui.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Gagal mengubah Customer Order: '.$e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();
            $co = CustomerOrder::findOrFail($id);
            if ($co->is_verified) {
                DB::rollBack();

                return response()->json(['success' => false, 'message' => 'Order sudah diverifikasi'], 500);
            }
            $nomor = $co->nomor;
            $co->deleted_by = auth()->id();
            $co->save();
            $co->delete();
            DB::commit();

            return response()->json(['success' => true, 'message' => 'Order "'.$nomor.'" berhasil dihapus']);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Gagal menghapus Order', 'error' => $e->getMessage()], 500);
        }
    }

    public function verify(Request $request, string $id)
    {
        try {

            DB::beginTransaction();
            $co = CustomerOrder::findOrFail($id);
            if ($co->is_verified) {
                return response()->json(['ok' => false, 'message' => 'Order sudah diverifikasi.'], 422);
            }
            $co->is_verified = 1;
            $co->verified_by = Auth::id();
            $co->verified_at = now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'));
            $co->unverified_at = null;
            $co->unverified_by = null;
            $co->unverified_reason = null;
            $co->save();

            // Ambil data sum qty per barang_id
            $sumQty = CustomerOrderBarang::join('customer_orders', 'customer_orders.id', 'customer_order_barangs.customer_order_id')
                ->whereNull('customer_order_barangs.parent_id')
                ->where('customer_orders.is_verified', 1)
                ->select(
                    'customer_order_barangs.barang_id',
                    DB::raw('coalesce(SUM(customer_order_barangs.qty)) as qty')
                )
                ->groupBy('customer_order_barangs.barang_id')
                ->get();

            // Update ke tabel ekstra_orders
            foreach ($sumQty as $item) {
                EkstraOrder::updateOrCreate(
                    ['barang_id' => $item->barang_id],
                    [
                        'qty_order' => $item->qty,
                    ]
                );
            }

            DB::commit();

            return response()->json(['ok' => true, 'message' => 'Order berhasil diverifikasi.', 'data' => ['is_verified' => (bool) $co->is_verified]]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['ok' => false, 'message' => 'Gagal verifikasi: '.$e->getMessage()], 500);
        }
    }

    public function unverify(Request $request, string $id)
    {
        try {
            DB::beginTransaction();
            $co = CustomerOrder::findOrFail($id);
            if (! $co->is_verified) {
                return response()->json(['ok' => false, 'message' => 'Order belum diverifikasi.'], 422);
            }
            if ($co->is_selesai) {
                return response()->json(['ok' => false, 'message' => 'Order sudah selesai.'], 422);
            }
            $v = Validator::make($request->all(), ['reason' => 'nullable|string|max:2000']);
            if ($v->fails()) {
                return response()->json(['ok' => false, 'message' => 'Validasi gagal.', 'errors' => $v->errors()], 422);
            }
            $co->is_verified = false;
            $co->unverified_by = Auth::id();
            $co->unverified_at = now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'));
            $co->unverified_reason = $request->reason ?? null;
            $co->verified_by = null;
            $co->verified_at = null;
            $co->selesai_manual = null;
            $co->selesai_at = null;
            $co->selesai_by = null;
            $co->save();

            // Ambil data sum qty per barang_id
            $sumQty = CustomerOrderBarang::join('customer_orders', 'customer_orders.id', 'customer_order_barangs.customer_order_id')
                ->whereNull('customer_order_barangs.parent_id')
                ->where('customer_orders.is_verified', 1)
                ->select(
                    'customer_order_barangs.barang_id',
                    DB::raw('coalesce(SUM(customer_order_barangs.qty)) as qty')
                )
                ->groupBy('customer_order_barangs.barang_id')
                ->get();

            // Update ke tabel ekstra_orders
            foreach ($sumQty as $item) {
                EkstraOrder::updateOrCreate(
                    ['barang_id' => $item->barang_id],
                    [
                        'qty_order' => $item->qty,
                    ]
                );
            }

            DB::commit();

            return response()->json(['ok' => true, 'message' => 'Verifikasi dibatalkan.', 'data' => ['is_verified' => (bool) $co->is_verified]]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Gagal batalkan verifikasi: '.$e->getMessage()], 500);
        }
    }

    public function complete(Request $request, string $id)
    {
        try {
            DB::beginTransaction();

            $co = $this->applyPenyediaScope(CustomerOrder::query(), $request->user())
                ->lockForUpdate()
                ->findOrFail($id);

            if (! $co->is_verified) {
                DB::rollBack();

                return response()->json([
                    'ok' => false,
                    'message' => 'Order harus diverifikasi terlebih dahulu.',
                ], 422);
            }

            if ($co->suratJalanCustomers()->exists()) {
                DB::rollBack();

                return response()->json([
                    'ok' => false,
                    'message' => 'Order sudah memiliki Surat Jalan.',
                ], 422);
            }

            if (! $co->pengeluarans()->where('is_verified', true)->exists()) {
                DB::rollBack();

                return response()->json([
                    'ok' => false,
                    'message' => 'Belum ada Pengeluaran terverifikasi untuk Order ini.',
                ], 422);
            }

            $co->forceFill([
                'is_selesai' => true,
                'selesai_manual' => true,
                'selesai_at' => now(env('TIMEZONE_WAKTU', 'Asia/Jakarta')),
                'selesai_by' => Auth::id(),
            ])->save();

            DB::commit();

            return response()->json([
                'ok' => true,
                'message' => 'Pengeluaran Order ditandai komplit.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => 'Gagal menandai Pengeluaran komplit: '.$e->getMessage(),
            ], 500);
        }
    }

    public function uncomplete(Request $request, string $id)
    {
        try {
            DB::beginTransaction();

            $co = $this->applyPenyediaScope(CustomerOrder::query(), $request->user())
                ->lockForUpdate()
                ->findOrFail($id);

            if ($co->suratJalanCustomers()->exists()) {
                DB::rollBack();

                return response()->json([
                    'ok' => false,
                    'message' => 'Status komplit tidak dapat dibatalkan karena Order sudah memiliki Surat Jalan.',
                ], 422);
            }

            $co->forceFill([
                'is_selesai' => false,
                'selesai_manual' => true,
                'selesai_at' => null,
                'selesai_by' => Auth::id(),
            ])->save();

            DB::commit();

            return response()->json([
                'ok' => true,
                'message' => 'Status Pengeluaran komplit dibatalkan.',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => 'Gagal membatalkan status komplit: '.$e->getMessage(),
            ], 500);
        }
    }

    public function completeDelivery(Request $request, string $id)
    {
        $validated = $request->validate([
            'nama_penerima' => ['required', 'string', 'max:255'],
            'jabatan_penerima' => ['required', 'string', 'max:100'],
            'nomor_hp_penerima' => ['required', 'string', 'max:20'],
            'photos' => ['required', 'array', 'min:1'],
            'photos.*' => ['required', 'image', 'mimes:jpeg,png,jpg,heic', 'max:5120'],
            'pdfs' => ['required', 'array', 'min:1'],
            'pdfs.*' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ], [
            'nama_penerima.required' => 'Nama penerima wajib diisi.',
            'jabatan_penerima.required' => 'Jabatan penerima wajib diisi.',
            'nomor_hp_penerima.required' => 'Nomor HP penerima wajib diisi.',
            'photos.required' => 'Minimal satu foto bukti wajib diunggah.',
            'photos.min' => 'Minimal satu foto bukti wajib diunggah.',
            'photos.*.image' => 'File bukti harus berupa gambar.',
            'photos.*.mimes' => 'Format foto harus jpeg, jpg, png, atau heic.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
            'pdfs.required' => 'Minimal satu file PDF wajib diunggah.',
            'pdfs.min' => 'Minimal satu file PDF wajib diunggah.',
            'pdfs.*.file' => 'Lampiran PDF harus berupa file.',
            'pdfs.*.mimes' => 'Format lampiran harus PDF.',
            'pdfs.*.max' => 'Ukuran setiap file PDF maksimal 10 MB.',
        ]);

        $storedPaths = [];

        try {
            DB::beginTransaction();

            $co = $this->applyPenyediaScope(CustomerOrder::query(), $request->user())
                ->lockForUpdate()
                ->findOrFail($id);

            if ($co->isRakitan()) {
                DB::rollBack();

                return back()->with('error', 'Order proyek rakitan selesai saat berita acara dari sekolah divalidasi di menu Verifikasi Sekolah.');
            }

            if ($co->diterima_at !== null) {
                DB::rollBack();

                return back()->with('error', 'Order ini sudah diselesaikan.');
            }

            if (! $co->suratJalanCustomers()->exists()) {
                DB::rollBack();

                return back()
                    ->withInput()
                    ->with('error', 'Order hanya dapat diselesaikan setelah Surat Jalan dibuat.');
            }

            $co->forceFill([
                'nama_penerima' => $validated['nama_penerima'],
                'nama_jabatan_penerima' => $validated['jabatan_penerima'],
                'nomor_hp_penerima' => $validated['nomor_hp_penerima'],
                'diterima_at' => now(env('TIMEZONE_WAKTU', 'Asia/Jakarta')),
                'diterima_by' => Auth::id(),
            ])->save();

            foreach ($request->file('photos') as $photo) {
                $path = $photo->store('media/penyelesaian_order', 'public');
                $storedPaths[] = $path;

                $co->media()->create([
                    'collection' => 'penyelesaian_order',
                    'disk' => 'public',
                    'path' => $path,
                    'original_name' => $photo->getClientOriginalName(),
                    'mime_type' => $photo->getClientMimeType(),
                    'size' => $photo->getSize(),
                ]);
            }

            foreach ($request->file('pdfs') as $pdf) {
                $path = $pdf->store('media/penyelesaian_order_pdf', 'public');
                $storedPaths[] = $path;

                $co->media()->create([
                    'collection' => 'penyelesaian_order_pdf',
                    'disk' => 'public',
                    'path' => $path,
                    'original_name' => $pdf->getClientOriginalName(),
                    'mime_type' => $pdf->getMimeType(),
                    'size' => $pdf->getSize(),
                ]);
            }

            DB::commit();

            return redirect()
                ->route('customer_orders.show', $co->id)
                ->with('success', 'Order berhasil diselesaikan.');
        } catch (\Throwable $e) {
            DB::rollBack();

            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            return back()
                ->withInput()
                ->with('error', 'Gagal menyelesaikan Order: '.$e->getMessage());
        }
    }

    private function generateNomor(string $prefix = 'CO'): string
    {
        $prefix = $prefix.'-'.now()->format('Ymd').'-';
        $last = CustomerOrder::withTrashed()->where('nomor', 'like', $prefix.'%')->orderBy('nomor', 'desc')->value('nomor');
        $seq = 1;
        if ($last && preg_match('/-(\d{4})$/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    private function normalizeItems(array $raw): array
    {
        $parents = [];
        $childrenByParent = [];
        foreach ($raw as $it) {
            $barangId = (int) ($it['barang_id'] ?? 0);
            $qtyParent = (int) ($it['qty'] ?? 0);
            $satuan = $it['satuan'] ?? null;
            $harga = (int) ($it['harga'] ?? 0);
            if ($barangId <= 0) {
                continue;
            }
            $hasChildren = ! empty($it['varian']) && is_array($it['varian']);
            if ($hasChildren) {
                foreach ($it['varian'] as $ch) {
                    $cBarangId = (int) ($ch['barang_id'] ?? 0);
                    $cVarianId = $ch['barang_varian_id'] ?? null;
                    $cQty = (int) ($ch['qty'] ?? 0);
                    $cSatuan = $ch['satuan'] ?? null;
                    $cHarga = (int) ($ch['harga'] ?? 0);
                    if ($cBarangId <= 0 || $cQty <= 0) {
                        continue;
                    }
                    $childrenByParent[$barangId] = $childrenByParent[$barangId] ?? [];
                    $found = false;
                    foreach ($childrenByParent[$barangId] as &$ex) {
                        if ((int) $ex['barang_id'] === $cBarangId && ($ex['barang_varian_id'] ?? null) == $cVarianId) {
                            $ex['qty'] += $cQty;
                            $found = true;
                            break;
                        }
                    }
                    unset($ex);
                    if (! $found) {
                        $childrenByParent[$barangId][] = ['barang_id' => $cBarangId, 'barang_varian_id' => $cVarianId, 'qty' => $cQty, 'satuan' => $cSatuan, 'harga' => $cHarga];
                    }
                }
                $sum = array_sum(array_map(fn ($x) => (int) $x['qty'], $childrenByParent[$barangId] ?? []));
                if ($sum > 0) {
                    $parents[$barangId] = ['barang_id' => $barangId, 'barang_varian_id' => null, 'qty' => $sum, 'satuan' => $satuan, 'harga' => $harga];
                }
            } else {
                if ($qtyParent <= 0) {
                    continue;
                }
                if (! isset($parents[$barangId])) {
                    $parents[$barangId] = ['barang_id' => $barangId, 'barang_varian_id' => null, 'qty' => $qtyParent, 'satuan' => $satuan, 'harga' => $harga];
                } else {
                    $parents[$barangId]['qty'] += $qtyParent;
                }
            }
        }
        $parents = array_values(array_filter($parents, fn ($p) => (int) $p['qty'] > 0));
        foreach ($childrenByParent as $k => $arr) {
            $childrenByParent[$k] = array_values($arr);
        }

        return [$parents, $childrenByParent];
    }

    private function mergeJsonItems(Request $request): void
    {
        if (! $request->filled('items_json')) {
            return;
        }

        $items = json_decode((string) $request->input('items_json'), true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($items)) {
            $request->merge(['items' => $items]);
        }
    }

    private function studentTotalsFromRequest(Request $request): array
    {
        $jumlahPria = (int) ($request->input('jumlah_pria') ?? 0);
        $jumlahWanita = (int) ($request->input('jumlah_wanita') ?? 0);

        return [
            'jumlah_pria' => $jumlahPria,
            'jumlah_wanita' => $jumlahWanita,
            'jumlah_siswa' => $jumlahPria + $jumlahWanita,
        ];
    }
}
