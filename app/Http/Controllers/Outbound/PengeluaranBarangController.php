<?php

namespace App\Http\Controllers\Outbound;

use App\Exports\PengeluaranBarangsExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Pengeluaran;
use App\Models\PengeluaranBarang;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderBarang;
use App\Models\Customer;
use App\Models\Barang;
use App\Models\BarangVarian;
use App\Models\Gudang;
use App\Models\KategoriBarang;
use App\Models\Kurir;
use App\Models\ReportStokPosView;
use App\Models\StokBarang;
use App\Models\SuratJalanCustomer;
use App\Services\CustomerOrderCompletionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use Auth;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
// use SnappyPdf;

use SimpleSoftwareIO\QrCode\Facades\QrCode;

use Barryvdh\Snappy\Facades\SnappyPdf;
use Maatwebsite\Excel\Facades\Excel;

class PengeluaranBarangController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.pengeluaran_barangs')->only(['index', 'show', 'export']);
        $this->middleware('permission:create.pengeluaran_barangs')->only(['create', 'store']);
        $this->middleware('permission:edit.pengeluaran_barangs')->only(['edit', 'update', 'updateKoli']);
        $this->middleware('permission:delete.pengeluaran_barangs')->only(['destroy', 'forceDelete', 'restore']);
    }

    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 10);
        $query = $this->buildIndexQuery($request);
        // Total koli semua sorting yang lolos filter, bukan hanya halaman ini.
        $totalKoli = (int) (clone $query)->reorder()->sum('pengeluarans.jumlah_koli');

        $pengeluaran_barangs = $query->paginate($perPage)->withQueryString();
        return view('outbound.pengeluaran_barangs.index', compact('pengeluaran_barangs', 'totalKoli'));
    }

    public function export(Request $request)
    {
        $query = $this->buildIndexQuery($request);

        return Excel::download(
            new PengeluaranBarangsExport($query),
            'sorting_barangs.xlsx'
        );
    }

    private function buildIndexQuery(Request $request)
    {
        $query = $this->applyPenyediaScope(Pengeluaran::query())->with(['customer:id,nama_customer,jenis_sekolah', 'gudang:id,nama_gudang']);
        if ($request->filled('search')) {
            $s = trim($request->string('search'));
            $query->where(function ($q) use ($s) {
                $q->where('nomor', 'like', "%{$s}%")
                    ->orWhere('nama_customer', 'like', "%{$s}%");
            });
        }
        if ($request->filled('date_from')) $query->whereDate('tanggal', '>=', $request->date_from);
        if ($request->filled('date_to')) $query->whereDate('tanggal', '<=', $request->date_to);
        // if ($request->has('is_verified') && $request->is_verified !== '') $query->where('is_verified', (bool)$request->boolean('is_verified'));


        if ($request->has('is_verified') && $request->is_verified != '') {
            $query->where('is_verified', (bool)$request->boolean('is_verified'));
        }


        if ($request->has('jenis_sekolah') && $request->jenis_sekolah != '') {
            // $query->where('jenis_sekolah', (bool)$request->boolean('jenis_sekolah'));
            $query->whereHas('customer', fn($c) => $c->where('jenis_sekolah', $request->jenis_sekolah));
        }



        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $allowed = ['nomor', 'tanggal', 'created_at'];
        if (!in_array($sortBy, $allowed, true)) $sortBy = 'created_at';
        $sortOrder = strtolower($sortOrder) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortOrder);

        return $query;
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $customers =  $this->applyPenyediaScope(Customer::orderBy('nama_customer'), request()->user())->get(['id', 'nama_customer', 'jenis_sekolah']);
        $barangs   =  $this->applyPenyediaScope(Barang::orderBy('nama_barang'), request()->user())->get(['id', 'nama_barang', 'satuan', 'kategori_barang_id']);
        $gudangs   =  $this->applyPenyediaScope(Gudang::orderBy('nama_gudang'), request()->user())->get(['id', 'nama_gudang']);

        $kategori_barangs   =  $this->applyPenyediaScope(KategoriBarang::orderBy('nama_kategori_barang'), request()->user())->get(['id', 'nama_kategori_barang', 'icon', 'class']);


        $customerOrder = null;
        if ($request->filled('customer_order_id')) $customerOrder = CustomerOrder::find($request->customer_order_id);
        return view('outbound.pengeluaran_barangs.create', compact('customers', 'barangs', 'gudangs', 'customerOrder', 'kategori_barangs'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {


        // return response()->json([
        //             'ok' => false,
        //             'message' => 'Gagal menambahkan Pengeluaran.',
        //             // 'errors' => $validator->errors(),
        //         ], 422);


        foreach (['catatan'] as $f) {
            if ($request->$f === '') $request->merge([$f => null]);
        }
        $validator = Validator::make($request->all(), [
            'nomor' => ['nullable', 'string', 'max:190', \App\Support\ProyekAktif::unique('pengeluarans', 'nomor')],
            'tanggal' => 'required|date',
            'grand_total' => 'required',
            'jumlah_koli' => 'required|integer|min:1',
            'customer_id' => 'required|exists:customers,id',
            'gudang_id' => 'required|exists:gudangs,id',
            'customer_order_id' => 'nullable|exists:customer_orders,id',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barangs,id',
            'items.*.barang_varian_id' => 'nullable|exists:barang_varians,id',
            'items.*.qty' => 'nullable|integer|min:0',
            'items.*.satuan' => 'nullable|string|max:50',
            'items.*.harga' => 'nullable|integer|min:0',
            'items.*.customer_order_barang_id' => 'nullable|exists:customer_order_barangs,id',
            'items.*.varian' => 'nullable|array',
            'items.*.varian.*.barang_id' => 'required_with:items.*.varian|exists:barangs,id',
            'items.*.varian.*.barang_varian_id' => 'nullable|exists:barang_varians,id',
            'items.*.varian.*.qty' => 'required_with:items.*.varian|integer|min:0',
            'items.*.varian.*.satuan' => 'nullable|string|max:50',
            'items.*.varian.*.harga' => 'nullable|integer|min:0',
            'items.*.varian.*.customer_order_barang_id' => 'nullable|exists:customer_order_barangs,id',
        ], ['tanggal.required' => 'Tanggal wajib diisi', 'customer_id.required' => 'Customer wajib dipilih', 'items.required' => 'Minimal 1 item harus diisi']);
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Gagal menambahkan Pengeluaran.',
                    'errors' => $validator->errors(),
                ], 422);
            }
            return back()->withErrors($validator)->withInput()->with('error', 'Gagal menambahkan Pengeluaran.');
        }

        $co = null;
        if ($request->filled('customer_order_id')) {
            $co = CustomerOrder::with(['barangs.barang'])->find($request->customer_order_id);
            if (!$co) {
                if ($request->expectsJson()) {
                    return response()->json(['ok' => false, 'message' => 'Customer Order tidak ditemukan.'], 422);
                }
                return back()->withInput()->with('error', 'Customer Order tidak ditemukan.');
            }
            if ((int)$co->customer_id !== (int)$request->customer_id) {
                if ($request->expectsJson()) {
                    return response()->json(['ok' => false, 'message' => 'Customer pada Pengeluaran harus sama dengan Customer pada Customer Order.'], 422);
                }
                return back()->withInput()->with('error', 'Customer pada Pengeluaran harus sama dengan Customer pada Customer Order.');
            }
        }

        $referenceError = $this->validateCustomerOrderItemReferences($request, $co);
        if ($referenceError) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $referenceError], 422);
            }
            return back()->withInput()->with('error', $referenceError);
        }

        $isFull = false;
        if ($co) {
            $issuedByOrderItem = $this->issuedQuantitiesForCustomerOrder($co->id);
            $remainingError = $this->validateCustomerOrderRemainingQuantities(
                $request,
                $co,
                $issuedByOrderItem
            );
            if ($remainingError) {
                if ($request->expectsJson()) {
                    return response()->json(['ok' => false, 'message' => $remainingError], 422);
                }
                return back()->withInput()->with('error', $remainingError);
            }

            $completionService = app(CustomerOrderCompletionService::class);
            $isFull = $completionService->quantitiesAreSingleFullIssue(
                $completionService->requiredQuantities($co),
                $this->requestedQuantitiesByCustomerOrderItem($request),
                $issuedByOrderItem
            );
        }

        $nomor = $request->nomor ?: $this->generateNomor('OUT');
        [$parents, $childrenByParent, $coMapByParent] = $this->normalizeItems($request->input('items', []));
        if (empty($parents)) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Tidak ada item dengan qty > 0.'], 422);
            }
            return back()->withInput()->with('error', 'Tidak ada item dengan qty > 0.');
        }

        try {
            DB::beginTransaction();

            $grand_total = (int) preg_replace('/\D/', '', Str::before($request->grand_total, ','));


            $cust = Customer::find($request->customer_id);
            $pengeluaran = Pengeluaran::create([
                'nomor' => $nomor,
                'customer_order_id' => $request->customer_order_id,
                'is_full' => $isFull,
                'tanggal' => $request->tanggal,
                'grand_total' => $grand_total,
                'jumlah_koli' => $request->jumlah_koli ?? 0,
                'tanggal_indonesia' => Carbon::parse($request->tanggal)->timezone(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->translatedFormat('d/m/Y'),
                'customer_id' => $request->customer_id,
                'nama_customer' => optional($cust)->nama_customer,
                'gudang_id' => $request->gudang_id,
                'catatan' => $request->catatan,
                'created_by' => Auth::id(),
                'last_updated_by' => Auth::id(),
            ]);

            $pengeluaran->update([
                'penyedia_id' => $request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null)
            ]);


            foreach ($parents as $p) {
                $parent = $pengeluaran->barangs()->create([
                    'barang_id' => $p['barang_id'],
                    'barang_varian_id' => null,
                    'qty' => (int)($p['qty'] ?? 0),
                    'satuan' => $p['satuan'] ?? null,
                    'harga' => (int)($p['harga'] ?? 0),
                    'parent_id' => null,
                    'customer_order_barang_id' => $coMapByParent[$p['barang_id']]['parent_cob_id'] ?? null,
                ]);
                foreach (($childrenByParent[$p['barang_id']] ?? []) as $ch) {
                    $pengeluaran->barangs()->create([
                        'barang_id' => $p['barang_id'],
                        'barang_varian_id' => $ch['barang_varian_id'] ?? null,
                        'qty' => (int)($ch['qty'] ?? 0),
                        'satuan' => $ch['satuan'] ?? $p['satuan'] ?? null,
                        'harga' => (int)($ch['harga'] ?? 0),
                        'parent_id' => $parent->id,
                        'customer_order_barang_id' => $ch['customer_order_barang_id'] ?? null,
                    ]);
                }
            }

            // Upload images (optional)
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    if (!$file || !$file->isValid()) continue;
                    $path = $file->store('media/pengeluarans', 'public');
                    $pengeluaran->media()->create([
                        'collection'    => 'pengeluaran_images',
                        'disk'          => 'public',
                        'path'          => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type'     => $file->getClientMimeType(),
                        'size'          => $file->getSize(),
                    ]);
                }
            }


            $this->logStokForPengeluaran($pengeluaran, -1, 'VERIFY OUT ' . ($pengeluaran->nomor ?? $pengeluaran->id));
            $pengeluaran->is_verified = true;
            $pengeluaran->verified_by = Auth::id();
            $pengeluaran->verified_at = now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'));
            $pengeluaran->unverified_at = null;
            $pengeluaran->unverified_by = null;
            $pengeluaran->unverified_reason = null;
            $pengeluaran->save();

            if ($co) {
                app(CustomerOrderCompletionService::class)->sync($co, Auth::id(), true);
            }




            //////////////////
            //  $ongkos_kirim = (int) preg_replace('/\D/', '', Str::before($request->ongkos_kirim, ','));


            // // $pengeluaran = Pengeluaran::with(['customer', 'barangs' => function ($q) {
            // //     $q->orderBy('id');
            // // }])->findOrFail($request->pengeluaran_id);

            // // Kurir

            // // SuratJalanCustomer
            // // Prevent duplicate for same Pengeluaran
            // $exists = SuratJalanCustomer::where('nomor_pengeluaran_barang', $pengeluaran->nomor)->exists();
            // if ($exists) {
            //     DB::rollBack();
            //     return back()->withInput()->with('error', 'Pengeluaran ini sudah memiliki Surat Jalan.');
            // }

            // $nomor = $request->nomor_surat_jalan ?: $this->generateNomor('SJC');
            // $kurir = Kurir::find(1);
            // $firstItemId = $pengeluaran->barangs->first()->id ?? null;

            // $sj = SuratJalanCustomer::create([
            //     'nomor_surat_jalan' => $nomor,
            //     'ongkos_kirim' => $ongkos_kirim,
            //     'tanggal' => $request->tanggal,
            //     'tanggal_indonesia' => Carbon::parse($request->tanggal)->timezone(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->translatedFormat('d/m/Y'),
            //     'kurir_id' => $kurir->id,
            //     'rincian_koli' => $request->catatan ?? "",
            //     'nama_kurir' => optional($kurir)->nama_kurir,
            //     'ekspedisi_id' => null,
            //     'nama_ekspedisi' => null,
            //     'nomor_pengeluaran_barang' => $pengeluaran->nomor,
            //     'pengeluaran_barang_id' => $firstItemId,
            //     'jumlah_koli' => (int)($request->jumlah_koli ?? 0),
            //     'jumlah_karung' => (int)($request->jumlah_karung ?? 0),
            //     'jumlah_kardus' => (int)($request->jumlah_kardus ?? 0),
            //     'customer_id' => $pengeluaran->customer_id,
            //     'nama_customer' => $pengeluaran->nama_customer ?: optional($pengeluaran->customer)->nama_customer,
            //     'is_terima' => false,
            //     'status_pengiriman' => null,
            //     'created_by' => Auth::id(),
            //     'last_updated_by' => Auth::id(),
            // ]);

            // $sj->update([
            //     'penyedia_id' => $request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null)
            // ]);


            // ReportStokPosView::generate();
            DB::commit();
            ReportStokPosView::generate();


            $message = 'Pengeluaran "' . $pengeluaran->nomor . '" berhasil dibuat.';
            $printUrl = route('pengeluaran_barangs.print_label_koli', ['id' => $pengeluaran->id]);
            $indexUrl = route('pengeluaran_barangs.index');

            if ($request->expectsJson()) {
                session()->flash('success', $message);

                return response()->json([
                    'ok' => true,
                    'message' => $message,
                    'redirect' => $indexUrl,
                    'index_url' => $indexUrl,
                    'print_url' => $printUrl,
                    'data' => ['id' => $pengeluaran->id, 'nomor' => $pengeluaran->nomor]
                ], 201);
            }
            return redirect()->route('pengeluaran_barangs.index')->with('success', $message);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Gagal menambahkan Pengeluaran: ' . $e->getMessage(),
                ], 500);
            }
            return back()->withInput()->with('error', 'Gagal menambahkan Pengeluaran: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $out = $this->applyPenyediaScope(Pengeluaran::query())->with([
            'customer',
            'gudang',
            'barangs.barang',
            'barangs.varianBarang',
            'barangs.customerOrderBarang',
            'barangs.children.varianBarang',
            'barangs.children.customerOrderBarang',
            'customerOrder',
            'creator',
            'updater',
            'deleter',
            'images'
        ])->findOrFail($id);

        $jumlah_pria =  PengeluaranBarang::whereNull('parent_id')->where('pengeluaran_id', $id)->whereIn('barang_id', function ($q) {
            $q->select('id')->from('barangs')->where('nama_barang', 'LIKE', 'CELANA%');
        })->sum('qty');

        $jumlah_wanita =  PengeluaranBarang::whereNull('parent_id')->where('pengeluaran_id', $id)->whereIn('barang_id', function ($q) {
            $q->select('id')->from('barangs')->where('nama_barang', 'LIKE', 'ROK%');
        })->sum('qty');

        $jumlah_siswa =  PengeluaranBarang::whereNull('parent_id')->where('pengeluaran_id', $id)->whereIn('barang_id', function ($q) {
            $q->select('id')->from('barangs')->where('nama_barang', 'LIKE', 'RANSEL%');
        })->sum('qty');



        // return [,];

        return view('outbound.pengeluaran_barangs.show', compact('out', 'jumlah_pria', 'jumlah_wanita', 'jumlah_siswa'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $out = $this->applyPenyediaScope(Pengeluaran::query())->with(['customer:id,nama_customer', 'gudang:id,nama_gudang', 'customerOrder:id,nomor,tanggal,customer_id,jumlah_qty', 'barangs' => function ($q) {
            $q->with(['barang:id,kode_barang,nama_barang,satuan', 'varianBarang:id,barang_id,nama_varian,barcode_varian', 'children.varianBarang:id,barang_id,nama_varian,barcode_varian'])->orderBy('id');
        }])->findOrFail($id);

        if (!$out->is_verified) {
            return redirect()
                ->route('pengeluaran_barangs.index')
                ->with('error', 'Pengeluaran hanya bisa diedit setelah dikonfirmasi.');
        }

        $prefillItems = [];
        $idx = 0;
        $roots = $out->barangs->whereNull('parent_id')->values();
        foreach ($roots as $root) {
            $barang = $root->barang;
            $children = $root->children;
            if ($children && $children->count() > 0) {
                $parent = ['barang_id' => $root->barang_id, 'barang_varian_id' => null, 'satuan' => $root->satuan ?: optional($barang)->satuan ?: '-', 'qty' => 0, 'customer_order_barang_id' => $root->customer_order_barang_id, 'varian' => [], '__meta' => ['barang_nama' => optional($barang)->nama_barang ?? '-', 'kode' => optional($barang)->kode_barang ?? '-', 'satuan' => optional($barang)->satuan ?? ($root->satuan ?? '-'), 'has_variants' => 1,], '__meta_var' => [],];
                $chIdx = 0;
                foreach ($children as $ch) {
                    $var = $ch->varianBarang;
                    $parent['varian'][$chIdx] = ['barang_id' => $root->barang_id, 'barang_varian_id' => $ch->barang_varian_id, 'satuan' => $ch->satuan ?: optional($barang)->satuan ?: '-', 'qty' => (int)$ch->qty, 'customer_order_barang_id' => $ch->customer_order_barang_id,];
                    $parent['__meta_var'][$chIdx] = ['barcode' => optional($var)->barcode_varian ?? '-', 'label' => optional($var)->nama_varian ?? '-'];
                    $chIdx++;
                }
                $prefillItems[$idx] = $parent;
                $idx++;
            } else {
                $prefillItems[$idx] = ['barang_id' => $root->barang_id, 'barang_varian_id' => null, 'satuan' => $root->satuan ?: optional($barang)->satuan ?: '-', 'qty' => (int)$root->qty, 'customer_order_barang_id' => $root->customer_order_barang_id, '__meta' => ['barang_nama' => optional($barang)->nama_barang ?? '-', 'kode' => optional($barang)->kode_barang ?? '-', 'satuan' => optional($barang)->satuan ?? ($root->satuan ?? '-'), 'has_variants' => 0,],];
                $idx++;
            }
        }

        $customers = $this->applyPenyediaScope(Customer::orderBy('nama_customer'), request()->user())->get(['id', 'nama_customer', 'jenis_sekolah']);
        $barangs   = $this->applyPenyediaScope(Barang::orderBy('nama_barang'), request()->user())->get(['id', 'nama_barang', 'satuan']);
        $gudangs   = $this->applyPenyediaScope(Gudang::orderBy('nama_gudang'), request()->user())->get(['id', 'nama_gudang']);
        return view('outbound.pengeluaran_barangs.edit', ['out' => $out, 'customers' => $customers, 'barangs' => $barangs, 'gudangs' => $gudangs, 'prefillItems' => $prefillItems]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        foreach (['catatan'] as $f) {
            if ($request->$f === '') $request->merge([$f => null]);
        }
        $out = $this->applyPenyediaScope(Pengeluaran::query())
            ->with(['barangs.children', 'barangs.barang:id,nama_barang,satuan'])
            ->findOrFail($id);

        if (!$out->is_verified) {
            return redirect()
                ->route('pengeluaran_barangs.index')
                ->with('error', 'Pengeluaran hanya bisa diubah setelah dikonfirmasi.');
        }

        $validator = Validator::make($request->all(), [
            'nomor' => ['nullable', 'string', 'max:190', \App\Support\ProyekAktif::unique('pengeluarans', 'nomor')->ignore($out->id)],
            'tanggal' => 'required|date',
            'jumlah_koli' => 'required|integer|min:1',
            'customer_id' => 'required|exists:customers,id',
            'gudang_id' => 'required|exists:gudangs,id',
            'grand_total' => 'required',
            'customer_order_id' => 'nullable|exists:customer_orders,id',
            'items' => 'required|array|min:1',
            'items.*.barang_id' => 'required|exists:barangs,id',
            'items.*.barang_varian_id' => 'nullable|exists:barang_varians,id',
            'items.*.qty' => 'nullable|integer|min:0',
            'items.*.satuan' => 'nullable|string|max:50',
            'items.*.harga' => 'nullable|integer|min:0',
            'items.*.customer_order_barang_id' => 'nullable|exists:customer_order_barangs,id',
            'items.*.varian' => 'nullable|array',
            'items.*.varian.*.barang_id' => 'required_with:items.*.varian|exists:barangs,id',
            'items.*.varian.*.barang_varian_id' => 'nullable|exists:barang_varians,id',
            'items.*.varian.*.qty' => 'required_with:items.*.varian|integer|min:0',
            'items.*.varian.*.satuan' => 'nullable|string|max:50',
            'items.*.varian.*.harga' => 'nullable|integer|min:0',
            'items.*.varian.*.customer_order_barang_id' => 'nullable|exists:customer_order_barangs,id',
        ], [
            'tanggal.required' => 'Tanggal wajib diisi',
            'jumlah_koli.required' => 'Jumlah koli wajib diisi.',
            'jumlah_koli.integer' => 'Jumlah koli harus berupa angka.',
            'jumlah_koli.min' => 'Jumlah koli minimal 1.',
            'customer_id.required' => 'Customer wajib dipilih',
            'items.required' => 'Minimal 1 item harus diisi'
        ]);
        if ($validator->fails()) return back()->withErrors($validator)->withInput()->with('error', 'Gagal mengubah Pengeluaran.');

        $co = null;
        if ($request->filled('customer_order_id')) {
            $co = CustomerOrder::with(['barangs.barang'])->find($request->customer_order_id);
            if (!$co) {
                return back()->withInput()->with('error', 'Customer Order tidak ditemukan.');
            }
            if ((int)$co->customer_id !== (int)$request->customer_id) {
                return back()->withInput()->with('error', 'Customer pada Pengeluaran harus sama dengan Customer pada Customer Order.');
            }
        }

        $referenceError = $this->validateCustomerOrderItemReferences($request, $co);
        if ($referenceError) {
            return back()->withInput()->with('error', $referenceError);
        }

        $isFull = false;
        if ($co) {
            $issuedByOrderItem = $this->issuedQuantitiesForCustomerOrder($co->id, $out->id);
            $remainingError = $this->validateCustomerOrderRemainingQuantities(
                $request,
                $co,
                $issuedByOrderItem
            );
            if ($remainingError) {
                return back()->withInput()->with('error', $remainingError);
            }

            $completionService = app(CustomerOrderCompletionService::class);
            $isFull = $completionService->quantitiesAreSingleFullIssue(
                $completionService->requiredQuantities($co),
                $this->requestedQuantitiesByCustomerOrderItem($request),
                $issuedByOrderItem
            );
        }

        [$parents, $childrenByParent, $coMapByParent] = $this->normalizeItems($request->input('items', []));
        if (empty($parents)) return back()->withInput()->with('error', 'Tidak ada item dengan qty > 0.');

        $originalCustomerOrderId = $out->customer_order_id ? (int)$out->customer_order_id : null;

        try {
            DB::beginTransaction();

            $this->logStokForPengeluaran($out, +1, 'REVERSE UPDATE OUT ' . ($out->nomor ?? $out->id));

            $grand_total = (int) preg_replace('/\D/', '', Str::before($request->grand_total, ','));
            $cust = Customer::find($request->customer_id);
            $out->update([
                'nomor' => $request->nomor ?: $out->nomor,
                'tanggal' => $request->tanggal,
                'tanggal_indonesia' => Carbon::parse($request->tanggal)->timezone(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->translatedFormat('d/m/Y'),
                'grand_total' => $grand_total,
                'jumlah_koli' => (int)($request->jumlah_koli ?? 0),
                'customer_id' => $request->customer_id,
                'nama_customer' => optional($cust)->nama_customer,
                'gudang_id' => $request->gudang_id,
                'customer_order_id' => $request->customer_order_id,
                'is_full' => $isFull,
                'catatan' => $request->catatan,
                'last_updated_by' => Auth::id()
            ]);
            $existingRoots = $out->barangs()->whereNull('parent_id')->with('children')->get();
            $existingByBarang = $existingRoots->keyBy('barang_id');
            $targetBarangIds = collect($parents)->pluck('barang_id')->map(fn($v) => (int)$v)->unique()->all();
            foreach ($parents as $p) {
                $barangId = (int)$p['barang_id'];
                $targetChildren = $childrenByParent[$barangId] ?? [];
                $hasVariants = !empty($targetChildren);
                $parent = $existingByBarang->get($barangId);
                if (!$parent) {
                    $parent = $out->barangs()->create(['barang_id' => $barangId, 'qty' => 0, 'satuan' => $p['satuan'] ?? null, 'harga' => (int)($p['harga'] ?? 0), 'parent_id' => null, 'customer_order_barang_id' => $coMapByParent[$barangId]['parent_cob_id'] ?? null]);
                    $existingByBarang->put($barangId, $parent);
                } else {
                    $parent->satuan = $p['satuan'] ?? $parent->satuan;
                    if (array_key_exists('harga', $p)) $parent->harga = (int)($p['harga'] ?? 0);
                    $parent->customer_order_barang_id = $coMapByParent[$barangId]['parent_cob_id'] ?? null;
                    $parent->save();
                }
                if ($hasVariants) {
                    $existingChildren = $parent->children()->get()->keyBy('barang_varian_id');
                    $sum = 0;
                    foreach ($targetChildren as $ch) {
                        $bvid = $ch['barang_varian_id'] ?? null;
                        if (!$bvid) continue;
                        $sum += (int)($ch['qty'] ?? 0);
                        $exist = $existingChildren->get($bvid);
                        if ($exist) {
                            $exist->qty = (int)($ch['qty'] ?? 0);
                            $exist->satuan = $ch['satuan'] ?? $exist->satuan;
                            if (array_key_exists('harga', $ch)) $exist->harga = (int)($ch['harga'] ?? 0);
                            $exist->customer_order_barang_id = $ch['customer_order_barang_id'] ?? null;
                            $exist->save();
                            $existingChildren->forget($bvid);
                        } else {
                            $out->barangs()->create(['barang_id' => $barangId, 'barang_varian_id' => $bvid, 'qty' => (int)($ch['qty'] ?? 0), 'satuan' => $ch['satuan'] ?? ($parent->satuan ?? null), 'harga' => (int)($ch['harga'] ?? 0), 'parent_id' => $parent->id, 'customer_order_barang_id' => $ch['customer_order_barang_id'] ?? null]);
                        }
                    }
                    foreach ($existingChildren as $left) $left->delete();
                    $parent->qty = $sum;
                    $parent->save();
                } else {
                    foreach ($parent->children()->get() as $c) $c->delete();
                    $parent->qty = (int)($p['qty'] ?? 0);
                    $parent->save();
                }
            }
            foreach ($existingRoots as $root) {
                if (!in_array((int)$root->barang_id, $targetBarangIds, true)) {
                    foreach ($root->children()->get() as $c) $c->delete();
                    $root->delete();
                }
            }

            // Handle media deletions
            $deleteIds = array_filter((array) $request->input('delete_media', []), fn($v) => (string)$v !== '');
            if (!empty($deleteIds)) {
                $toDelete = $out->media()->whereIn('id', $deleteIds)->get();
                foreach ($toDelete as $m) {
                    try {
                        if ($m->path) Storage::disk($m->disk ?: 'public')->delete($m->path);
                    } catch (\Throwable $e) {
                    }
                    $m->delete();
                }
            }

            // Append new images
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $file) {
                    if (!$file || !$file->isValid()) continue;
                    $path = $file->store('media/pengeluarans', 'public');
                    $out->media()->create([
                        'collection'    => 'pengeluaran_images',
                        'disk'          => 'public',
                        'path'          => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type'     => $file->getClientMimeType(),
                        'size'          => $file->getSize(),
                    ]);
                }
            }

            $out->refresh();
            $this->logStokForPengeluaran($out, -1, 'UPDATE OUT ' . ($out->nomor ?? $out->id));

            collect([$originalCustomerOrderId, $out->customer_order_id])
                ->filter()
                ->unique()
                ->each(function ($customerOrderId) {
                    app(CustomerOrderCompletionService::class)->sync(
                        CustomerOrder::findOrFail($customerOrderId),
                        Auth::id(),
                        true
                    );
                });

            DB::commit();
            ReportStokPosView::generate();
            return redirect()->route('pengeluaran_barangs.index')->with('success', 'Pengeluaran "' . $out->nomor . '" berhasil diperbarui.');
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Gagal mengubah Pengeluaran: ' . $e->getMessage());
        }
    }

    public function updateKoli(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), [
            'jumlah_koli' => 'required|integer|min:1',
        ], [
            'jumlah_koli.required' => 'Jumlah koli wajib diisi.',
            'jumlah_koli.integer' => 'Jumlah koli harus berupa angka.',
            'jumlah_koli.min' => 'Jumlah koli minimal 1.',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Gagal mengubah jumlah koli.',
                    'errors' => $validator->errors(),
                ], 422);
            }

            return back()->withErrors($validator)->withInput()->with('error', 'Gagal mengubah jumlah koli.');
        }

        $out = DB::transaction(function () use ($id, $request) {
            $out = $this->applyPenyediaScope(Pengeluaran::query())
                ->lockForUpdate()
                ->findOrFail($id);
            $out->jumlah_koli = (int) $request->jumlah_koli;
            $out->last_updated_by = Auth::id();
            $out->save();

            return $out;
        });

        $message = 'Jumlah koli pengeluaran "' . $out->nomor . '" berhasil diperbarui.';

        if ($request->expectsJson() || $request->ajax()) {
            session()->flash('success', $message);

            return response()->json([
                'ok' => true,
                'message' => $message,
                'print_url' => route('pengeluaran_barangs.print_label_koli', $out->id),
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();
            $out = Pengeluaran::findOrFail($id);
            if ($out->is_verified) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Pengeluaran sudah diverifikasi'], 500);
            }
            $nomor = $out->nomor;
            $out->deleted_by = auth()->id();
            $out->save();
            $out->delete();
            DB::commit();
            return response()->json(['success' => true, 'message' => 'Pengeluaran "' . $nomor . '" berhasil dihapus']);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Gagal menghapus Pengeluaran', 'error' => $e->getMessage()], 500);
        }
    }

    public function verify(Request $request, string $id)
    {
        try {
            $out = $this->applyPenyediaScope(Pengeluaran::query())->with(['barangs.children', 'barangs.barang:id,nama_barang,satuan'])->findOrFail($id);
            if ($out->is_verified) {
                return response()->json(['ok' => false, 'message' => 'Pengeluaran sudah diverifikasi.'], 422);
            }
            DB::beginTransaction();
            $this->logStokForPengeluaran($out, -1, 'VERIFY OUT ' . ($out->nomor ?? $out->id));
            $out->is_verified = true;
            $out->verified_by = Auth::id();
            $out->verified_at = now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'));
            $out->unverified_at = null;
            $out->unverified_by = null;
            $out->unverified_reason = null;
            $out->save();
            if ($out->customer_order_id) {
                app(CustomerOrderCompletionService::class)->sync(
                    CustomerOrder::findOrFail($out->customer_order_id),
                    Auth::id(),
                    true
                );
            }

            // ReportStokPosView::generate();
            DB::commit();
            ReportStokPosView::generate();
            return response()->json(['ok' => true, 'message' => 'Pengeluaran berhasil diverifikasi.', 'data' => ['is_verified' => (bool)$out->is_verified]]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['ok' => false, 'message' => 'Gagal verifikasi: ' . $e->getMessage()], 500);
        }
    }

    public function unverify(Request $request, string $id)
    {
        try {
            $out = $this->applyPenyediaScope(Pengeluaran::query())->with(['barangs.children', 'barangs.barang:id,nama_barang,satuan'])->findOrFail($id);
            if (!$out->is_verified) {
                return response()->json(['ok' => false, 'message' => 'Pengeluaran belum diverifikasi.'], 422);
            }
            if ($out->is_selesai) {
                return response()->json(['ok' => false, 'message' => 'Pengeluaran sudah selesai.'], 422);
            }
            $v = Validator::make($request->all(), ['reason' => 'nullable|string|max:2000']);
            if ($v->fails()) {
                return response()->json(['ok' => false, 'message' => 'Validasi gagal.', 'errors' => $v->errors()], 422);
            }
            DB::beginTransaction();
            $reason = trim((string)($request->reason ?? ''));
            $label = 'UNVERIFY OUT ' . ($out->nomor ?? $out->id) . ($reason ? (' - ' . $reason) : '');
            $this->logStokForPengeluaran($out, +1, $label);
            $out->is_verified = false;
            $out->unverified_by = Auth::id();
            $out->unverified_at = now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'));
            $out->unverified_reason = $reason ?: null;
            $out->verified_by = null;
            $out->verified_at = null;
            $out->save();
            if ($out->customer_order_id) {
                app(CustomerOrderCompletionService::class)->sync(
                    CustomerOrder::findOrFail($out->customer_order_id),
                    Auth::id(),
                    true
                );
            }
            DB::commit();
            ReportStokPosView::generate();
            return response()->json(['ok' => true, 'message' => 'Verifikasi Pengeluaran dibatalkan.', 'data' => ['is_verified' => (bool)$out->is_verified]]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['ok' => false, 'message' => 'Gagal batalkan verifikasi: ' . $e->getMessage()], 500);
        }
    }

    private function logStokForPengeluaran(Pengeluaran $out, int $sign, string $note = null): void
    {
        $gudangId = $out->gudang_id;
        $creator = Auth::id();
        $roots = $out->barangs()->whereNull('parent_id')->with(['children', 'barang:id,satuan'])->get();
        foreach ($roots as $parent) {
            $children = $parent->children;
            $hasChildren = $children && $children->count() > 0;
            $qtyParent = (int)$parent->qty;
            if ($hasChildren) {
                $qtyParent = (int)$children->sum('qty');
            }
            StokBarang::create(['barang_id' => $parent->barang_id, 'barang_varian_id' => null, 'gudang_id' => $gudangId, 'qty' => $sign * $qtyParent, 'satuan' => $parent->satuan ?? optional($parent->barang)->satuan, 'keterangan' => $note, 'ref_model' => \App\Models\PengeluaranBarang::class, 'ref_id' => $parent->id, 'created_by' => $creator, 'last_updated_by' => $creator,]);
            if ($hasChildren) {
                foreach ($children as $ch) {
                    StokBarang::create(['barang_id' => $parent->barang_id, 'barang_varian_id' => $ch->barang_varian_id, 'gudang_id' => $gudangId, 'qty' => $sign * (int)$ch->qty, 'satuan' => $ch->satuan ?? $parent->satuan ?? optional($parent->barang)->satuan, 'keterangan' => $note, 'ref_model' => \App\Models\PengeluaranBarang::class, 'ref_id' => $ch->id, 'created_by' => $creator, 'last_updated_by' => $creator,]);
                }
            }
        }
    }

    private function generateNomor(string $prefix = 'OUT'): string
    {
        $prefix = $prefix . '-' . now()->format('Ymd') . '-';
        $last = $this->applyPenyediaScope(Pengeluaran::query())->withTrashed()->where('nomor', 'like', $prefix . '%')->orderBy('nomor', 'desc')->value('nomor');
        $seq = 1;
        if ($last && preg_match('/-(\d{4})$/', $last, $m)) $seq = (int)$m[1] + 1;
        return $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);
    }

    private function normalizeItems(array $raw): array
    {
        $parents = [];
        $childrenByParent = [];
        $coMapByParent = [];
        foreach ($raw as $it) {
            $barangId = (int)($it['barang_id'] ?? 0);
            $qtyParent = (int)($it['qty'] ?? 0);
            $satuan = $it['satuan'] ?? null;
            $harga = (int)($it['harga'] ?? 0);
            $cobId = $it['customer_order_barang_id'] ?? null;
            if ($barangId <= 0) continue;
            $hasChildren = !empty($it['varian']) && is_array($it['varian']);
            if ($hasChildren) {
                foreach ($it['varian'] as $ch) {
                    $cVarianId = $ch['barang_varian_id'] ?? null;
                    $cQty = (int)($ch['qty'] ?? 0);
                    $cSatuan = $ch['satuan'] ?? null;
                    $cHarga = (int)($ch['harga'] ?? 0);
                    $cCObId = $ch['customer_order_barang_id'] ?? null;
                    if ($cQty <= 0) continue;
                    $childrenByParent[$barangId] = $childrenByParent[$barangId] ?? [];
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
                        $childrenByParent[$barangId][] = ['barang_varian_id' => $cVarianId, 'qty' => $cQty, 'satuan' => $cSatuan, 'harga' => $cHarga, 'customer_order_barang_id' => $cCObId];
                    }
                    if ($cVarianId) {
                        $coMapByParent[$barangId]['children'] = $coMapByParent[$barangId]['children'] ?? [];
                        $coMapByParent[$barangId]['children'][$cVarianId] = $cCObId;
                    }
                }
                $sum = array_sum(array_map(fn($x) => (int)$x['qty'], $childrenByParent[$barangId] ?? []));
                if ($sum > 0) {
                    $parents[$barangId] = ['barang_id' => $barangId, 'qty' => $sum, 'satuan' => $satuan, 'harga' => $harga];
                    if ($cobId) {
                        $coMapByParent[$barangId]['parent_cob_id'] = $cobId;
                    }
                }
            } else {
                if ($qtyParent <= 0) continue;
                if (!isset($parents[$barangId])) {
                    $parents[$barangId] = ['barang_id' => $barangId, 'qty' => $qtyParent, 'satuan' => $satuan, 'harga' => $harga];
                    if ($cobId) {
                        $coMapByParent[$barangId]['parent_cob_id'] = $cobId;
                    }
                } else {
                    $parents[$barangId]['qty'] += $qtyParent;
                }
            }
        }
        $parents = array_values(array_filter($parents, fn($p) => (int)$p['qty'] > 0));
        foreach ($childrenByParent as $k => $arr) {
            $childrenByParent[$k] = array_values($arr);
        }
        return [$parents, $childrenByParent, $coMapByParent];
    }

    // === AJAX endpoints for Customer Order modal integration ===
    public function ajaxCOByCustomer(Request $request)
    {
        $customerId = (int) $request->query('customer_id');
        if ($customerId <= 0) return response()->json([]);
        $cos = CustomerOrder::query()
            ->where('customer_id', $customerId)
            // ->where('is_verified', true)
            ->where(function ($q) {
                $q->where('is_selesai', false)->orWhereNull('is_selesai');
            })
            ->orderBy('tanggal', 'desc')->orderBy('id', 'desc')
            ->get(['id', 'nomor', 'tanggal', 'jumlah_qty']);
        $result = $cos->map(fn($co) => [
            'id' => $co->id,
            'nomor' => $co->nomor,
            'tanggal' => optional($co->tanggal)->format('d-m-Y'),
            'jumlah_qty' => (int)($co->jumlah_qty ?? 0)
        ]);
        return response()->json($result);
    }

    public function ajaxCOItems(Request $request, CustomerOrder $co)
    {
        $roots = $co->barangs()->whereNull('parent_id')->with(['barang:id,kode_barang,nama_barang,satuan,kategori_barang_id', 'varian' => function ($q) {
            $q->with(['varianBarang:id,barang_id,nama_varian,barcode_varian']);
        }])->orderBy('id')->get();

        $categoryIds = $roots
            ->pluck('barang.kategori_barang_id')
            ->filter()
            ->unique()
            ->values();
        $categoryMap = $this->applyPenyediaScope(
            KategoriBarang::whereIn('id', $categoryIds),
            request()->user()
        )->get(['id', 'nama_kategori_barang'])->keyBy('id');

        $excludePengeluaranId = (int) $request->query('exclude_pengeluaran_id');
        $issuedByOrderItem = $this->issuedQuantitiesForCustomerOrder(
            $co->id,
            $excludePengeluaranId > 0 ? $excludePengeluaranId : null
        );

        $items = [];
        $categoryTotals = [];
        foreach ($roots as $root) {
            $barang = $root->barang;
            $children = $root->varian;
            $has = $children && $children->count() > 0;
            $categoryId = optional($barang)->kategori_barang_id;
            $categoryKey = $categoryId ? (string)$categoryId : 'uncategorized';
            $categoryName = $categoryId
                ? optional($categoryMap->get($categoryId))->nama_kategori_barang
                : 'Tanpa Kategori';
            $orderQty = (int)$root->qty;

            if (!isset($categoryTotals[$categoryKey])) {
                $categoryTotals[$categoryKey] = [
                    'id' => $categoryId,
                    'nama_kategori_barang' => $categoryName ?: 'Tanpa Kategori',
                    'order_qty' => 0,
                    'remaining_qty' => 0,
                ];
            }
            $issuedQty = (int)($issuedByOrderItem[$root->id] ?? 0);
            $remainingQty = max($orderQty - $issuedQty, 0);
            $item = [
                'barang' => [
                    'id' => $root->barang_id,
                    'kode_barang' => optional($barang)->kode_barang,
                    'nama_barang' => optional($barang)->nama_barang,
                    'satuan' => optional($barang)->satuan,
                    'kategori_barang_id' => $categoryId,
                ],
                'has_variants' => $has ? 1 : 0,
                'qty' => $orderQty,
                'issued_qty' => $issuedQty,
                'remaining_qty' => $remainingQty,
                'cob_id' => $root->id,
                'varians' => [],
            ];
            if ($has) {
                $variantIssuedTotal = 0;
                $variantRemainingTotal = 0;
                foreach ($children as $ch) {
                    $vb = $ch->varianBarang;
                    $variantOrderQty = (int)$ch->qty;
                    $variantIssuedQty = (int)($issuedByOrderItem[$ch->id] ?? 0);
                    $variantRemainingQty = max($variantOrderQty - $variantIssuedQty, 0);
                    $variantIssuedTotal += $variantIssuedQty;
                    $variantRemainingTotal += $variantRemainingQty;
                    $item['varians'][] = [
                        'barang_varian_id' => $ch->barang_varian_id,
                        'barcode_varian' => optional($vb)->barcode_varian,
                        'label' => optional($vb)->nama_varian,
                        'qty' => $variantOrderQty,
                        'issued_qty' => $variantIssuedQty,
                        'remaining_qty' => $variantRemainingQty,
                        'cob_id' => $ch->id,
                    ];
                }
                $item['issued_qty'] = $variantIssuedTotal;
                $item['remaining_qty'] = $variantRemainingTotal;
            }
            $categoryTotals[$categoryKey]['order_qty'] += $orderQty;
            $categoryTotals[$categoryKey]['remaining_qty'] += $item['remaining_qty'];
            $items[] = $item;
        }
        return response()->json([
            'co_id' => $co->id,
            'nomor' => $co->nomor,
            'order_qty' => (int)$roots->sum('qty'),
            'remaining_qty' => array_sum(array_column($categoryTotals, 'remaining_qty')),
            'categories' => array_values($categoryTotals),
            'items' => $items,
        ]);
    }

    private function validateCustomerOrderItemReferences(Request $request, ?CustomerOrder $co): ?string
    {
        $rawItems = $request->input('items', []);
        $references = [];

        foreach ($rawItems as $item) {
            if (!empty($item['customer_order_barang_id'])) {
                $references[] = [
                    'id' => (int)$item['customer_order_barang_id'],
                    'barang_id' => (int)($item['barang_id'] ?? 0),
                    'barang_varian_id' => null,
                    'must_be_parent' => true,
                ];
            }

            foreach (($item['varian'] ?? []) as $variant) {
                if (empty($variant['customer_order_barang_id'])) {
                    continue;
                }
                $references[] = [
                    'id' => (int)$variant['customer_order_barang_id'],
                    'barang_id' => (int)($variant['barang_id'] ?? $item['barang_id'] ?? 0),
                    'barang_varian_id' => (int)($variant['barang_varian_id'] ?? 0),
                    'must_be_parent' => false,
                ];
            }
        }

        if (empty($references)) {
            return null;
        }
        if (!$co) {
            return 'Referensi item Customer Order tidak boleh dikirim tanpa memilih Sekolah Order.';
        }

        $orderItems = $co->barangs->keyBy('id');
        foreach ($references as $reference) {
            $orderItem = $orderItems->get($reference['id']);
            if (!$orderItem || (int)$orderItem->barang_id !== $reference['barang_id']) {
                return 'Referensi barang tidak sesuai dengan Sekolah Order terpilih.';
            }
            if ($reference['must_be_parent']) {
                if ($orderItem->parent_id !== null) {
                    return 'Referensi barang induk tidak sesuai dengan Sekolah Order terpilih.';
                }
                continue;
            }
            if (
                $orderItem->parent_id === null
                || (int)$orderItem->barang_varian_id !== $reference['barang_varian_id']
            ) {
                return 'Referensi varian barang tidak sesuai dengan Sekolah Order terpilih.';
            }
        }

        return null;
    }

    private function validateCustomerOrderRemainingQuantities(
        Request $request,
        CustomerOrder $co,
        ?\Illuminate\Support\Collection $issuedByOrderItem = null
    ): ?string {
        $requestedByOrderItem = $this->requestedQuantitiesByCustomerOrderItem($request);

        if ($requestedByOrderItem->isEmpty()) {
            return null;
        }

        $issuedByOrderItem ??= $this->issuedQuantitiesForCustomerOrder($co->id);
        $orderItems = $co->barangs->keyBy('id');

        foreach ($requestedByOrderItem as $orderItemId => $requestedQty) {
            $orderItem = $orderItems->get((int)$orderItemId);
            if (!$orderItem) {
                continue;
            }

            $remainingQty = max(
                (int)$orderItem->qty - (int)$issuedByOrderItem->get((int)$orderItemId, 0),
                0
            );
            if ((int)$requestedQty <= $remainingQty) {
                continue;
            }

            $barangName = $orderItem->relationLoaded('barang')
                ? (optional($orderItem->getRelation('barang'))->nama_barang ?: 'barang tersebut')
                : 'barang tersebut';
            return "Qty {$barangName} melebihi sisa order. Sisa yang belum dikeluarkan: {$remainingQty}.";
        }

        return null;
    }

    private function requestedQuantitiesByCustomerOrderItem(
        Request $request
    ): \Illuminate\Support\Collection {
        $requestedByOrderItem = collect();

        foreach ($request->input('items', []) as $item) {
            $parentReference = (int)($item['customer_order_barang_id'] ?? 0);
            $parentQty = (int)($item['qty'] ?? 0);
            if ($parentReference > 0 && $parentQty > 0) {
                $requestedByOrderItem->put(
                    $parentReference,
                    (int)$requestedByOrderItem->get($parentReference, 0) + $parentQty
                );
            }

            foreach (($item['varian'] ?? []) as $variant) {
                $variantReference = (int)($variant['customer_order_barang_id'] ?? 0);
                $variantQty = (int)($variant['qty'] ?? 0);
                if ($variantReference <= 0 || $variantQty <= 0) {
                    continue;
                }
                $requestedByOrderItem->put(
                    $variantReference,
                    (int)$requestedByOrderItem->get($variantReference, 0) + $variantQty
                );
            }
        }

        return $requestedByOrderItem;
    }

    private function issuedQuantitiesForCustomerOrder(int $customerOrderId, ?int $excludePengeluaranId = null): \Illuminate\Support\Collection
    {
        return PengeluaranBarang::query()
            ->join('pengeluarans', 'pengeluarans.id', '=', 'pengeluaran_barangs.pengeluaran_id')
            ->where('pengeluarans.customer_order_id', $customerOrderId)
            ->when($excludePengeluaranId, function ($q) use ($excludePengeluaranId) {
                $q->where('pengeluarans.id', '!=', $excludePengeluaranId);
            })
            ->where('pengeluarans.is_verified', true)
            ->whereNull('pengeluarans.deleted_at')
            ->whereNull('pengeluaran_barangs.deleted_at')
            ->whereNotNull('pengeluaran_barangs.customer_order_barang_id')
            ->select(
                'pengeluaran_barangs.customer_order_barang_id',
                DB::raw('SUM(pengeluaran_barangs.qty) as issued_qty')
            )
            ->groupBy('pengeluaran_barangs.customer_order_barang_id')
            ->pluck('issued_qty', 'pengeluaran_barangs.customer_order_barang_id');
    }

    public function printPdf(string $id)
    {
        $out = $this->applyPenyediaScope(Pengeluaran::query())->with([
            'customer',
            'gudang',
            'barangs.barang',
            'barangs.children.varianBarang',
            'images'
        ])->findOrFail($id);

        $filename = 'OUT-' . ($out->nomor ?: $out->id) . '.pdf';


        $jumlah_pria =  PengeluaranBarang::whereNull('parent_id')->where('pengeluaran_id', $id)->whereIn('barang_id', function ($q) {
            $q->select('id')->from('barangs')->where('nama_barang', 'LIKE', 'CELANA%');
        })->sum('qty');

        $jumlah_wanita =  PengeluaranBarang::whereNull('parent_id')->where('pengeluaran_id', $id)->whereIn('barang_id', function ($q) {
            $q->select('id')->from('barangs')->where('nama_barang', 'LIKE', 'ROK%');
        })->sum('qty');

        $jumlah_siswa =  PengeluaranBarang::whereNull('parent_id')->where('pengeluaran_id', $id)->whereIn('barang_id', function ($q) {
            $q->select('id')->from('barangs')->where('nama_barang', 'LIKE', 'RANSEL%');
        })->sum('qty');


        // return view('outbound.pengeluaran_barangs.pdf_bj', [
        //     'out' => $out,
        // ]);

        $pdf = Pdf::loadView('outbound.pengeluaran_barangs.cetak', compact('out', 'jumlah_pria', 'jumlah_wanita', 'jumlah_siswa'))->setPaper('A4', 'portrait')->setOptions(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true, 'isPhpEnabled' => true]);
        return $pdf->stream($filename);
    }

    public function printLabelKoli(string $id)
    {
        $out = $this->applyPenyediaScope(Pengeluaran::query())->with([
            'customer',
            'gudang',
            'barangs.barang',
            'barangs.children.varianBarang',
            'images'
        ])->findOrFail($id);



        $kategori_barang  =  KategoriBarang::whereIn('id',function($q) use ($id){
                $q->select('barangs.kategori_barang_id')
                ->from('pengeluaran_barangs')
                ->where('pengeluaran_barangs.pengeluaran_id',$id)
                ->join('barangs','barangs.id','pengeluaran_barangs.barang_id')
                ->whereNull('pengeluaran_barangs.deleted_at')
                ->whereNull('barangs.deleted_at');
        })
        ->groupBy('nama_kategori_barang')
        ->select('nama_kategori_barang')
        ->get()->pluck('nama_kategori_barang')->implode('-');




        $widthMm  = 100;
        $heightMm = 100;

        // QR size ~75% dari tinggi label
        $qrSizePx = (int) round($heightMm * 3.78 * 0.75);
        if ($qrSizePx < 60) $qrSizePx = 60;

        // 1 page = 1 label
        $pt    = 72 / 25.4;
        $paper = [0, 0, $widthMm * $pt, $heightMm * $pt];

        $qrs = [];
        for ($i = 0; $i < $out->jumlah_koli; $i++) {
            $nomorKoli = $out->nomor . '-' . ($i + 1);
            $qrPng     = QrCode::format('png')->size($qrSizePx)->margin(1)->generate($nomorKoli);
            $qrs[]     = (object) [
                'qr'    => 'data:image/png;base64,' . base64_encode($qrPng),
                'nomor' => $nomorKoli,
                'urutan'=>$i+1,
            ];
        }

        $filename = 'LABEL-KOLI-' . $out->nomor . '.pdf';

        $pdf = Pdf::loadView('outbound.pengeluaran_barangs.label_koli', [
            'qrs' => $qrs,
            'out'=>$out,
            'kategori_barang'=>$kategori_barang
        ])
            ->setPaper($paper)
            ->setOptions([
                'isRemoteEnabled'      => true,
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled'         => true,
            ]);

        return $pdf->stream($filename);
    }
}
