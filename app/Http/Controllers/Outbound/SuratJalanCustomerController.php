<?php

namespace App\Http\Controllers\Outbound;

use App\Exports\SuratJalanCustomersExport;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderSiswa;
use App\Models\KategoriBarang;
use App\Models\Kota;
use App\Models\Kurir;
use App\Models\Pengeluaran;
use App\Models\PengeluaranBarang;
use App\Models\SuratJalanCustomer;
use App\Services\CustomerOrderCompletionService;
use App\Services\StatusSortingService;
use App\Services\SuratJalanGabunganService;
use Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

use setasign\Fpdi\Fpdi;


class SuratJalanCustomerController extends Controller
{
    public function __construct(
        private CustomerOrderCompletionService $completionService,
        private SuratJalanGabunganService $gabungan,
        private StatusSortingService $statusSorting
    ) {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.surat_jalan_customers')->only(['index', 'export']);
        $this->middleware('permission:view.surat_jalan_customers,view.laporan_order_sekolah')->only('show');
        $this->middleware('permission:create.surat_jalan_customers')->only(['create', 'store']);
        $this->middleware('permission:edit.surat_jalan_customers')->only(['edit', 'update']);
        $this->middleware('permission:delete.surat_jalan_customers')->only(['destroy']);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 10);
        $query = $this->buildIndexQuery($request);

        $surat_jalan_customers = $query->paginate($perPage)->withQueryString();
        // Status sorting per order, hanya untuk surat jalan di halaman ini.
        $statusSorting = $this->statusSorting->ringkasan($surat_jalan_customers->pluck('customer_order_id'));

        // Pilihan kabupaten/kota hanya yang punya sekolah dengan surat jalan.
        $kotas = Kota::query()
            ->whereIn('id', Customer::query()
                ->whereIn('id', $this->applyPenyediaScope(SuratJalanCustomer::query())->select('customer_id'))
                ->select('kota_id'))
            ->orderBy('nama_kota')
            ->get(['id', 'nama_kota']);

        return view('outbound.surat_jalan_customers.index', compact('surat_jalan_customers', 'statusSorting', 'kotas'));
    }

    public function export(Request $request)
    {
        $query = $this->buildIndexQuery($request);

        return Excel::download(
            new SuratJalanCustomersExport($query),
            'surat_jalan_customers.xlsx'
        );
    }

    private function buildIndexQuery(Request $request)
    {
        $query = $this->applyPenyediaScope(SuratJalanCustomer::query())->with([
            'kurir:id,nama_kurir',
            'ekspedisi:id,nama_ekspedisi',
            'customer:id,nama_customer',
            'customerOrder:id,nomor',
            'induk:id,nomor_surat_jalan',
        ])->withCount([
            'saudaraSatuOrder as jumlah_sj_satu_order',
            'anggotaGabungan as jumlah_anggota_gabungan',
        ]);

        if ($request->filled('search')) {
            $s = trim($request->string('search'));
            $query->where(function ($q) use ($s) {
                $q->where('nomor_surat_jalan', 'like', "%{$s}%")
                    ->orWhere('nomor_pengeluaran_barang', 'like', "%{$s}%")
                    ->orWhere('nama_customer', 'like', "%{$s}%");
            });
        }
        if ($request->integer('kota_id') > 0) {
            $kotaId = $request->integer('kota_id');
            $query->whereHas('customer', fn ($customer) => $customer->where('kota_id', $kotaId));
        }
        if ($request->filled('date_from')) {
            $query->whereDate('tanggal', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('tanggal', '<=', $request->date_to);
        }
        if ($request->has('is_verified') && $request->is_verified !== '') {
            $f = $request->is_verified;
            if ($f === 'not_verified') {
                $query->where(function ($q) {
                    $q->whereNull('status_pengiriman')->orWhere('status_pengiriman', '!=', 'verified');
                })->where(function ($q) {
                    $q->whereNull('is_terima')->orWhere('is_terima', false);
                });
            } elseif ($f === 'shipping') {
                $query->where('status_pengiriman', 'verified')->where(function ($q) {
                    $q->whereNull('is_terima')->orWhere('is_terima', false);
                });
            } elseif ($f === 'done') {
                $query->where('status_pengiriman', 'verified')->where('is_terima', true);
            } elseif ($f === '1') {
                $query->where('status_pengiriman', 'verified');
            } elseif ($f === '0') {
                $query->where(function ($q) {
                    $q->whereNull('status_pengiriman')->orWhere('status_pengiriman', '!=', 'verified');
                });
            }
        }
        if ($request->filled('status_sorting')) {
            $this->statusSorting->saring($query, (string) $request->status_sorting);
        }
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $allowed = ['nomor_surat_jalan', 'tanggal', 'created_at'];
        if (! in_array($sortBy, $allowed, true)) {
            $sortBy = 'created_at';
        }
        $sortOrder = strtolower($sortOrder) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortOrder);

        return $query;
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $kurirs = Kurir::query()
            ->when(true, function ($query) {

                $user = request()->user();
                if ($user->penyedia_id != null) {
                    $query->where('kurirs.penyedia_id', request()->user()->penyedia_id);
                }
            })
            ->leftJoin('ekspedisis', 'ekspedisis.id', '=', 'kurirs.ekspedisi_id')
            ->orderBy('kurirs.nama_kurir')
            ->selectRaw("kurirs.id, CONCAT(kurirs.nama_kurir, ' - ', COALESCE(ekspedisis.nama_ekspedisi, '')) AS nama_kurir")
            ->get();

        $ordersToEvaluate = $this->applyPenyediaScope(CustomerOrder::query(), request()->user())
            ->where('is_verified', true)
            ->where(function ($query) {
                $query->where('is_selesai', false)->orWhereNull('is_selesai');
            })
            ->whereNull('selesai_manual')
            ->whereHas('pengeluarans', fn($query) => $query->where('is_verified', true))
            ->get();
        foreach ($ordersToEvaluate as $order) {
            $this->completionService->sync($order, request()->user()?->id);
        }

        $customers = $this->applyPenyediaScope(Customer::orderBy('nama_customer'), request()->user())
            ->get(['id', 'nama_customer', 'jenis_sekolah']);

        return view('outbound.surat_jalan_customers.create', compact('kurirs', 'customers'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        foreach (['nomor_surat_jalan'] as $f) {
            if ($request->$f === '') {
                $request->merge([$f => null]);
            }
        }
        $v = Validator::make($request->all(), [
            'nomor_surat_jalan' => ['nullable', 'string', 'max:190', \App\Support\ProyekAktif::unique('surat_jalan_customers', 'nomor_surat_jalan')],
            'tanggal' => ['required', 'date'],
            'customer_id' => ['required', 'exists:customers,id'],
            'customer_order_id' => ['required', 'exists:customer_orders,id'],
            'pengeluaran_ids' => ['required', 'array', 'min:1'],
            'pengeluaran_ids.*' => ['required', 'integer', 'distinct', 'exists:pengeluarans,id'],
            'kurir_id' => ['required', 'exists:kurirs,id'],

            'ongkos_kirim' => ['required'],

            'rincian_koli' => ['nullable'],
            'catatan' => ['nullable'],

            'jumlah_karung' => ['nullable', 'integer', 'min:0'],
            'jumlah_kardus' => ['nullable', 'integer', 'min:0'],
        ], [
            'tanggal.required' => 'Tanggal wajib diisi',
            'customer_id.required' => 'Customer wajib dipilih',
            'customer_order_id.required' => 'Nomor Order wajib dipilih',
            'pengeluaran_ids.required' => 'Minimal satu Pengeluaran wajib dipilih',
            'kurir_id.required' => 'Kurir wajib dipilih',
        ]);
        if ($v->fails()) {
            return back()->withErrors($v)->withInput()->with('error', 'Gagal menambahkan Surat Jalan.');
        }

        try {
            DB::beginTransaction();

            $ongkos_kirim = (int) preg_replace('/\D/', '', Str::before($request->ongkos_kirim, ','));

            $order = $this->applyPenyediaScope(CustomerOrder::query(), $request->user())
                ->with('customer')
                ->lockForUpdate()
                ->findOrFail($request->customer_order_id);
            if ((int) $order->customer_id !== (int) $request->customer_id) {
                DB::rollBack();

                return back()->withInput()->with('error', 'Order tidak sesuai dengan Customer yang dipilih.');
            }
            $pengeluaranIds = collect($request->input('pengeluaran_ids', []))
                ->map(fn($id) => (int) $id)
                ->filter()
                ->unique()
                ->values();
            $pengeluarans = $this->applyPenyediaScope(Pengeluaran::query(), $request->user())
                ->with(['customer', 'barangs' => fn($q) => $q->orderBy('id')])
                ->where('customer_order_id', $order->id)
                ->where('customer_id', $order->customer_id)
                ->where('is_verified', true)
                ->whereIn('id', $pengeluaranIds)
                ->orderBy('tanggal')
                ->orderBy('id')
                ->get();

            if ($pengeluaranIds->isEmpty() || $pengeluarans->count() !== $pengeluaranIds->count()) {
                DB::rollBack();

                return back()->withInput()->with('error', 'Pengeluaran yang dipilih tidak valid untuk Order ini.');
            }

            // Order sudah di-lock di atas, jadi dua penyimpanan untuk order yang sama berjalan bergantian.
            $suratJalanPemakai = $this->suratJalanPemakaiPengeluaran($pengeluarans->pluck('id'));
            if ($suratJalanPemakai->isNotEmpty()) {
                DB::rollBack();

                $detail = $pengeluarans
                    ->filter(fn($pengeluaran) => $suratJalanPemakai->has($pengeluaran->id))
                    ->map(fn($pengeluaran) => $pengeluaran->nomor . ' (Surat Jalan ' . $suratJalanPemakai->get($pengeluaran->id)->nomor_surat_jalan . ')')
                    ->implode(', ');

                return back()->withInput()->with('error', 'Pengeluaran sudah dipakai di Surat Jalan lain: ' . $detail . '.');
            }

            $nomor = $request->nomor_surat_jalan ?: $this->generateNomor('SJC');
            $kurir = Kurir::find($request->kurir_id);
            $firstItemId = $pengeluarans
                ->flatMap(fn($pengeluaran) => $pengeluaran->barangs)
                ->first()?->id;
            $jumlahKoli = (int) $pengeluarans->sum(
                fn($pengeluaran) => (int) ($pengeluaran->jumlah_koli ?? 0)
            );

            $sj = SuratJalanCustomer::create([
                'nomor_surat_jalan' => $nomor,
                'ongkos_kirim' => $ongkos_kirim,
                'tanggal' => $request->tanggal,
                'tanggal_indonesia' => Carbon::parse($request->tanggal)->timezone(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->translatedFormat('d/m/Y'),
                'kurir_id' => $request->kurir_id,
                'rincian_koli' => $request->rincian_koli ?? '',
                'nama_kurir' => optional($kurir)->nama_kurir,
                'ekspedisi_id' => null,
                'catatan' => $request->catatan,
                'nama_ekspedisi' => null,
                'nomor_pengeluaran_barang' => $order->nomor,
                'pengeluaran_barang_id' => $firstItemId,
                'customer_order_id' => $order->id,
                'jumlah_koli' => $jumlahKoli,
                'jumlah_karung' => (int) ($request->jumlah_karung ?? 0),
                'jumlah_kardus' => (int) ($request->jumlah_kardus ?? 0),
                'customer_id' => $order->customer_id,
                'nama_customer' => $order->nama_customer ?: optional($order->customer)->nama_customer,
                'is_terima' => false,
                'status_pengiriman' => null,
                'created_by' => Auth::id(),
                'last_updated_by' => Auth::id(),
            ]);

            $sj->update([
                'penyedia_id' => $request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null),
            ]);
            $sj->pengeluarans()->attach($pengeluarans->pluck('id')->all());
            Pengeluaran::query()
                ->whereIn('id', $pengeluarans->pluck('id'))
                ->update([
                    'is_selesai' => true,
                    'selesai_at' => now(env('TIMEZONE_WAKTU', 'Asia/Jakarta')),
                    'selesai_by' => Auth::id(),
                ]);

            DB::commit();

            // return redirect()->route('surat_jalan_customers.print', $sj->id)->with('success', 'Surat Jalan "' . $sj->nomor_surat_jalan . '" berhasil dibuat.');
            return redirect()->route('surat_jalan_customers.index')->with('success', 'Surat Jalan berhasil diperbarui.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Gagal menambahkan Surat Jalan: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $query = $this->applyPenyediaScope(SuratJalanCustomer::query());
        if (! request()->user()->can('view.surat_jalan_customers')) {
            // Izin laporan hanya membuka surat jalan dari order yang terlihat di laporan.
            $query->whereHas('customerOrder', fn ($order) => $this->applyPenyediaScope($order));
        }

        $sj = $query
            ->with(['kurir', 'ekspedisi', 'customer.kota', 'customerOrder.customer.kota', 'deliveryPdfs', 'dokumenTambahans'])
            ->findOrFail($id);
        $outs = $this->resolvePengeluaransForSuratJalan($sj, [
            'barangs' => fn($q) => $q->orderBy('id'),
            'barangs.children.varianBarang',
            'barangs.barang:id,kode_barang,nama_barang,satuan',
            'customer:id,nama_customer',
            'gudang:id,nama_gudang',
            'images',
        ]);
        $out = $outs->first();
        $suratJalanSatuOrder = $this->suratJalanSatuOrder($sj);

        return view('outbound.surat_jalan_customers.show', compact('sj', 'outs', 'out', 'suratJalanSatuOrder'));
    }

    /**
     * Semua surat jalan untuk order yang sama, termasuk surat jalan ini dan yang sudah
     * dihapus, urut waktu dibuat. Qty dijumlah di level terkecil (baris varian bila ada,
     * selain itu baris barang induknya).
     */
    private function suratJalanSatuOrder(SuratJalanCustomer $sj): Collection
    {
        if (! $sj->customer_order_id) {
            return collect();
        }

        $daftar = $sj->saudaraSatuOrder()
            ->withTrashed()
            ->with(['pengeluarans:id,nomor', 'induk:id,nomor_surat_jalan'])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $qty = DB::table('surat_jalan_customer_pengeluaran as sjp')
            ->join('pengeluarans as p', 'p.id', '=', 'sjp.pengeluaran_id')
            ->join('pengeluaran_barangs as pb', 'pb.pengeluaran_id', '=', 'p.id')
            ->whereIn('sjp.surat_jalan_customer_id', $daftar->pluck('id'))
            ->whereNull('p.deleted_at')
            ->whereNull('pb.deleted_at')
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('pengeluaran_barangs as pb_anak')
                    ->whereColumn('pb_anak.parent_id', 'pb.id')
                    ->whereNull('pb_anak.deleted_at');
            })
            ->groupBy('sjp.surat_jalan_customer_id')
            ->selectRaw('sjp.surat_jalan_customer_id, COALESCE(SUM(pb.qty), 0) as qty')
            ->pluck('qty', 'sjp.surat_jalan_customer_id');

        return $daftar->each(fn (SuratJalanCustomer $item) => $item->setAttribute('qty_barang', (int) ($qty[$item->id] ?? 0)));
    }


    // public function printPdf(string $id)
    // {

    // // return "a";
    //     $sj = $this->applyPenyediaScope(SuratJalanCustomer::query())
    //         ->with(['kurir', 'ekspedisi', 'customer', 'customerOrder'])
    //         ->findOrFail($id);
    //     $outs = $this->resolvePengeluaransForSuratJalan($sj, [
    //         'customer.kecamatan',
    //         'gudang',
    //         'creator',
    //         'verifer',
    //         'barangs' => fn($q) => $q->orderBy('id'),
    //         'barangs.barang',
    //         'barangs.children.varianBarang',
    //         'images',
    //     ]);
    //     $out = $outs->first();

    //     $allBarangs = $outs->flatMap(fn(Pengeluaran $pengeluaran) => $pengeluaran->barangs)->values();
    //     $parentBarangs = $allBarangs->whereNull('parent_id');
    //     $sumByPrefix = static function (string $prefix) use ($parentBarangs): int {
    //         return (int) $parentBarangs
    //             ->filter(function (PengeluaranBarang $item) use ($prefix) {
    //                 $namaBarang = (string) optional($item->barang)->nama_barang;

    //                 return stripos($namaBarang, $prefix) === 0;
    //             })
    //             ->sum('qty');
    //     };
    //     $pengeluaranSummary = [
    //         'jumlah_pria' => $sumByPrefix('CELANA'),
    //         'jumlah_wanita' => $sumByPrefix('ROK'),
    //         'jumlah_siswa' => $sumByPrefix('RANSEL'),
    //     ];

    //     $pdfOptions = [
    //         'isRemoteEnabled' => true,
    //         'isHtml5ParserEnabled' => true,
    //         'isPhpEnabled' => true,
    //     ];
    //     $viewData = [
    //         'sj' => $sj,
    //         'logo'=>$this->getlogobase64(),
    //         'out' => $out,
    //         'outs' => $outs,
    //         'allBarangs' => $allBarangs,
    //         'pengeluaranSummary' => $pengeluaranSummary,
    //     ];


    //     // $filename = 'OUT-' . ($out->nomor ?: $out->id) . '.pdf';


    //          $filename = 'SJC-'.($sj->nomor_surat_jalan ?: $sj->id).'.pdf';
    //     $pdf = Pdf::loadView('outbound.surat_jalan_customers.cetak_berita_acara', $viewData)->setPaper('A4', 'portrait')->setOptions($pdfOptions);

    //     return $pdf->stream($filename);



    //     // $pdf = Pdf::loadView('outbound.surat_jalan_customers.cetak_berita_acara', compact('out', 'jumlah_pria', 'jumlah_wanita', 'jumlah_siswa'))->setPaper('A4', 'portrait')->setOptions(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true, 'isPhpEnabled' => true]);
    //     // return $pdf->stream($filename);
    // }


    /**
     * Dokumen cetak yang tersedia: kunci route => [nama blade, akhiran nama file].
     */
    private const DOKUMEN_CETAK = [
        'bast' => ['cetak_berita_acara', 'BAST'],
        'surat_jalan' => ['pdf', 'SJ'],
        'data_siswa' => ['data_siswa', 'DATA-SISWA'],
        'checklist_barang' => ['checklist_barang', 'CHECKLIST-BARANG'],
        // 'checklist_koli' => ['checklist_koli', 'CHECKLIST-KOLI'],
        'surat_jalan_v2' => ['pdf_v2', 'SJ-V2'],
        'checklist_barang_v2' => ['checklist_barang_v2', 'CHECKLIST-BARANG-V2'],
    ];

    /**
     * Dokumen yang ikut "Cetak Semua". Versi V2 hanya dicetak lewat tombolnya sendiri.
     */
    private const DOKUMEN_CETAK_SEMUA = ['bast', 'surat_jalan', 'data_siswa', 'checklist_barang'];

    public function printPdf(string $id, ?string $dokumen = null)
    {
        try {
            $dokumen = $dokumen ?: 'all';
            if ($dokumen !== 'all' && ! isset(self::DOKUMEN_CETAK[$dokumen])) {
                abort(404);
            }

            $dokumenDicetak = $dokumen === 'all'
                ? self::DOKUMEN_CETAK_SEMUA
                : [$dokumen];

            $sj = $this->applyPenyediaScope(SuratJalanCustomer::query())
                ->with(self::RELASI_SURAT_JALAN_CETAK)
                ->findOrFail($id);
            $outs = $this->resolvePengeluaransForSuratJalan($sj, $this->relasiPengeluaranCetak());

            $mergedPdf = $this->renderDokumenPdf($sj, $outs, $dokumenDicetak);

            $akhiranFile = $dokumen === 'all' ? '' : '-' . self::DOKUMEN_CETAK[$dokumen][1];
            $filename = 'SJC-' . ($sj->nomor_surat_jalan ?: $sj->id) . $akhiranFile . '.pdf';

            return response($mergedPdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $filename . '"',
            ]);
        } catch (\Throwable $th) {
            return "a";
        }
    }

    /**
     * AJAX: isi pop-up Cetak Gabungan, yaitu semua surat jalan dari order dan sekolah yang sama.
     */
    public function gabungan(string $id)
    {
        $sj = $this->applyPenyediaScope(SuratJalanCustomer::query())->findOrFail($id);
        $saudara = $this->gabungan->saudara($sj);
        $indukId = $this->gabungan->indukDisarankan($sj, $saudara);
        $nomorById = $saudara->pluck('nomor_surat_jalan', 'id');

        // Isi tiap surat jalan: sorting (pengeluaran) dan kategori barangnya.
        $saudara->load([
            'pengeluarans' => fn($q) => $q->orderBy('pengeluarans.tanggal')->orderBy('pengeluarans.id'),
            'pengeluarans.barangs.barang:id,nama_barang,kategori_barang_id',
        ]);
        $kategoriIds = $saudara
            ->flatMap(fn(SuratJalanCustomer $item) => $item->pengeluarans)
            ->flatMap(fn(Pengeluaran $pengeluaran) => $pengeluaran->barangs)
            ->pluck('barang.kategori_barang_id')
            ->filter()
            ->unique()
            ->values();
        $namaKategori = $this->applyPenyediaScope(KategoriBarang::whereIn('id', $kategoriIds), request()->user())
            ->pluck('nama_kategori_barang', 'id');

        return response()->json([
            'dibuka_id' => (int) $sj->id,
            'induk_id' => $indukId,
            'anggota_ids' => $saudara
                ->filter(fn(SuratJalanCustomer $item) => (int) $item->gabung_ke_id === $indukId)
                ->pluck('id')
                ->values(),
            'surat_jalans' => $saudara->map(function (SuratJalanCustomer $item) use ($saudara, $nomorById, $namaKategori) {
                $kelompok = $this->gabungan->idKelompok($item, $saudara);
                $terverifikasi = $this->gabungan->sudahVerifikasi($item);

                return [
                    'id' => $item->id,
                    'nomor' => $item->nomor_surat_jalan,
                    'tanggal_text' => optional($item->tanggal)->format('d/m/Y'),
                    'jumlah_koli' => (int) ($item->jumlah_koli ?? 0),
                    'status_label' => $item->is_terima
                        ? 'Selesai'
                        : ($terverifikasi ? 'Proses Pengiriman' : 'Belum diverifikasi'),
                    'is_terima' => (bool) $item->is_terima,
                    'is_verified' => $terverifikasi,
                    'gabung_ke_id' => $item->gabung_ke_id ? (int) $item->gabung_ke_id : null,
                    'kelompok_id' => $kelompok,
                    'kelompok_nomor' => $kelompok ? $nomorById->get($kelompok) : null,
                    'simpan_url' => route('surat_jalan_customers.gabungan.simpan', $item->id),
                    'cetak_url' => route('surat_jalan_customers.print_gabungan', $item->id),
                    'sortings' => $item->pengeluarans->map(fn(Pengeluaran $pengeluaran) => [
                        'nomor' => $pengeluaran->nomor,
                        'tanggal_text' => optional($pengeluaran->tanggal)->format('d/m/Y'),
                        'jumlah_koli' => (int) ($pengeluaran->jumlah_koli ?? 0),
                        'kategori' => $this->ringkasKategori($pengeluaran->barangs, $namaKategori),
                    ])->values(),
                    'kategori' => $this->ringkasKategori(
                        $item->pengeluarans->flatMap(fn(Pengeluaran $pengeluaran) => $pengeluaran->barangs),
                        $namaKategori
                    ),
                ];
            })->values(),
        ]);
    }

    /**
     * AJAX: status sorting order milik surat jalan {id}, yaitu qty order, sudah disortir,
     * dan jadi surat jalan, untuk pop-up di daftar surat jalan.
     */
    public function statusSorting(Request $request, string $id)
    {
        $sj = $this->applyPenyediaScope(SuratJalanCustomer::query())->findOrFail($id);
        $order = $sj->customer_order_id
            ? CustomerOrder::query()->with('customer:id,nama_customer')->find($sj->customer_order_id)
            : null;
        if (! $order) {
            return response()->json([
                'message' => 'Surat jalan ini tidak terhubung ke order, jadi status sortingnya tidak bisa dihitung.',
            ], 404);
        }

        $user = $request->user();

        return response()->json($this->statusSorting->detail(
            $order,
            $sj,
            (bool) $user?->can('view.customer_orders'),
            (bool) $user?->can('view.pengeluaran_barangs')
        ));
    }

    /**
     * Total qty per kategori barang, dihitung di level terkecil (varian bila ada,
     * selain itu barang induknya) supaya baris induk tidak terhitung dua kali.
     *
     * @return array<int, array{nama: string, qty: int}>
     */
    private function ringkasKategori($barangs, $namaKategori): array
    {
        $barangs = collect($barangs);
        $punyaAnak = $barangs->whereNotNull('parent_id')->pluck('parent_id')->map(fn($id) => (int) $id)->unique();

        return $barangs
            ->reject(fn(PengeluaranBarang $item) => $punyaAnak->contains((int) $item->id))
            ->groupBy(fn(PengeluaranBarang $item) => $namaKategori->get(optional($item->barang)->kategori_barang_id) ?? 'Tanpa Kategori')
            ->map(fn($items, $nama) => ['nama' => (string) $nama, 'qty' => (int) $items->sum('qty')])
            ->sortBy('nama')
            ->values()
            ->all();
    }

    /**
     * AJAX: simpan susunan gabungan dengan surat jalan {id} sebagai induk (pemilik QR).
     */
    public function simpanGabungan(Request $request, string $id)
    {
        $induk = $this->applyPenyediaScope(SuratJalanCustomer::query())->findOrFail($id);
        $anggotaIds = collect(Arr::wrap($request->input('anggota_ids', [])))
            ->filter(fn($value) => is_numeric($value))
            ->all();

        try {
            $anggota = $this->gabungan->simpan($induk, $anggotaIds, Auth::id());
        } catch (ValidationException $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Gabungan belum bisa disimpan.',
                'errors' => collect($e->errors())->flatten()->values(),
            ], 422);
        }

        $message = $anggota->isEmpty()
            ? 'Gabungan dilepas. Surat Jalan ' . $induk->nomor_surat_jalan . ' dicetak sendiri.'
            : 'Gabungan disimpan: ' . collect([$induk])->concat($anggota)->pluck('nomor_surat_jalan')->implode(' + ') . '.';

        return response()->json([
            'ok' => true,
            'message' => $message,
            'print_url' => route('surat_jalan_customers.print_gabungan', $induk->id),
        ]);
    }

    /**
     * Cetak dokumen pilihan (query "dokumen[]", bawaannya sama dengan Cetak PDF Semua) untuk induk
     * dan anggotanya dalam satu PDF. QR memakai id induk, jadi menyelesaikan induk ikut menyelesaikan anggota.
     */
    public function printGabungan(Request $request, string $id)
    {
        $dokumenDicetak = $this->dokumenGabunganDipilih($request);
        if ($dokumenDicetak === []) {
            return redirect()->route('surat_jalan_customers.index')
                ->with('error', 'Pilih minimal satu dokumen untuk cetak gabungan.');
        }

        $induk = $this->applyPenyediaScope(SuratJalanCustomer::query())
            ->with(self::RELASI_SURAT_JALAN_CETAK)
            ->findOrFail($id);

        // Yang dibuka anggota: cetak dari induknya supaya QR-nya benar.
        if ($induk->gabung_ke_id && SuratJalanCustomer::whereKey($induk->gabung_ke_id)->exists()) {
            return redirect()->route(
                'surat_jalan_customers.print_gabungan',
                array_merge($request->query(), ['id' => $induk->gabung_ke_id])
            );
        }

        $semua = $this->gabungan->suratJalanCetak($induk);
        $outs = $semua
            ->flatMap(fn(SuratJalanCustomer $sj) => $this->resolvePengeluaransForSuratJalan($sj, $this->relasiPengeluaranCetak()))
            ->unique('id')
            ->values();

        if ($induk->customer_order_id) {
            $pelanggaran = $this->gabungan->periksaQty((int) $induk->customer_order_id, $outs);
            if ($pelanggaran !== []) {
                return redirect()->route('surat_jalan_customers.index')->with(
                    'error',
                    'Cetak gabungan dibatalkan karena qty surat jalan melebihi order. ' . implode(' ', $pelanggaran)
                );
            }
        }

        try {
            $mergedPdf = $this->renderDokumenPdf(
                $this->gabungan->suratJalanUntukCetak($induk, $semua),
                $outs,
                $dokumenDicetak
            );
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('surat_jalan_customers.index')
                ->with('error', 'Gagal mencetak surat jalan gabungan: ' . $e->getMessage());
        }

        $akhiranFile = count($dokumenDicetak) === 1 ? '-' . self::DOKUMEN_CETAK[$dokumenDicetak[0]][1] : '';
        $filename = 'SJC-GABUNGAN-' . ($induk->nomor_surat_jalan ?: $induk->id) . $akhiranFile . '.pdf';

        return response($mergedPdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    /**
     * Dokumen yang dicentang untuk cetak gabungan, diurutkan seperti DOKUMEN_CETAK.
     * Tanpa parameter "dokumen" berarti sama dengan Cetak PDF (Semua); kunci yang tidak dikenal diabaikan.
     */
    private function dokumenGabunganDipilih(Request $request): array
    {
        if (! $request->has('dokumen')) {
            return self::DOKUMEN_CETAK_SEMUA;
        }

        $dipilih = collect(Arr::wrap($request->query('dokumen')))
            ->filter(fn($item) => is_string($item))
            ->flatMap(fn(string $item) => explode(',', $item))
            ->map(fn(string $item) => trim($item))
            ->all();

        return array_values(array_filter(
            array_keys(self::DOKUMEN_CETAK),
            fn(string $kunci) => in_array($kunci, $dipilih, true)
        ));
    }

    private const RELASI_SURAT_JALAN_CETAK = ['kurir', 'ekspedisi', 'customer', 'customer.kota', 'customerOrder', 'customerOrder.barangs.barang'];

    private function relasiPengeluaranCetak(): array
    {
        return [
            'customer.kecamatan',
            'gudang',
            'creator',
            'verifer',
            'barangs' => fn($q) => $q->orderBy('id'),
            'barangs.barang',
            'barangs.children.varianBarang',
            'images',
        ];
    }

    /**
     * Render dokumen cetak surat jalan (BAST, surat jalan, data siswa, checklist)
     * dari satu surat jalan beserta pengeluarannya, lalu gabungkan jadi satu PDF.
     */
    private function renderDokumenPdf(SuratJalanCustomer $sj, $outs, array $dokumenDicetak): string
    {
        $out = $outs->first();

        $allBarangs = $outs->flatMap(fn(Pengeluaran $pengeluaran) => $pengeluaran->barangs)->values();
        $parentBarangs = $allBarangs->whereNull('parent_id');
        $sumByPrefix = static function (string $prefix) use ($parentBarangs): int {
            return (int) $parentBarangs
                ->filter(function (PengeluaranBarang $item) use ($prefix) {
                    $namaBarang = (string) optional($item->barang)->nama_barang;

                    return stripos($namaBarang, $prefix) === 0;
                })
                ->sum('qty');
        };
        $pengeluaranSummary = [
            'jumlah_pria' => $sumByPrefix('CELANA'),
            'jumlah_wanita' => $sumByPrefix('ROK'),
            'jumlah_siswa' => $sumByPrefix('RANSEL'),
        ];

        $orderBarangs = optional($sj->customerOrder)->barangs ?? collect();
        $orderParentBarangs = $orderBarangs->whereNull('parent_id');
        $orderChildrenByParent = $orderBarangs->whereNotNull('parent_id')->groupBy('parent_id');
        $rincianBarangKategori = [
            'seragam' => (int) (optional($sj->customerOrder)->jumlah_siswa ?? 0),
            'tas' => 0,
            'sepatu' => 0,
        ];
        foreach ($orderParentBarangs as $item) {
            $namaBarang = (string) optional($item->barang)->nama_barang;
            $childs = $orderChildrenByParent->get($item->id) ?? collect();
            $qty = $childs->count() > 0 ? (int) $childs->sum('qty') : (int) ($item->qty ?? 0);

            if (stripos($namaBarang, 'TAS') === 0) {
                $rincianBarangKategori['tas'] += $qty;
            } elseif (stripos($namaBarang, 'SEPATU') === 0) {
                $rincianBarangKategori['sepatu'] += $qty;
            }
        }

        $categoryIds = $allBarangs
            ->pluck('barang.kategori_barang_id')
            ->filter()
            ->unique()
            ->values();
        $categoryNameMap = $this->applyPenyediaScope(KategoriBarang::whereIn('id', $categoryIds), request()->user())
            ->pluck('nama_kategori_barang', 'id');

        $rincianKoliBreakdown = collect();
        foreach ($outs as $pengeluaran) {
            $kategoriLabel = $pengeluaran->barangs
                ->pluck('barang.kategori_barang_id')
                ->filter()
                ->unique()
                ->map(fn($categoryId) => $categoryNameMap->get($categoryId))
                ->filter()
                ->sort()
                ->values()
                ->implode('-');
            $kategoriLabel = $kategoriLabel !== '' ? $kategoriLabel : 'Tanpa Kategori';

            $rincianKoliBreakdown[$kategoriLabel] = ($rincianKoliBreakdown[$kategoriLabel] ?? 0)
                + (int) ($pengeluaran->jumlah_koli ?? 0);
        }

        $checklistCustomerOrder = $this->resolveChecklistCustomerOrder($sj, $outs);
        $checklistBarang = $this->buildChecklistBarang(
            $checklistCustomerOrder ? $checklistCustomerOrder->barangs : $allBarangs
        );

        $pdfOptions = [
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'isPhpEnabled' => true,
        ];


        // return CustomerOrderSiswa::where('customer_order_id',$sj->customer_order_id)->get();

        $data_siswas = CustomerOrderSiswa::where('customer_order_siswas.customer_order_id', $sj->customer_order_id)
            ->join('siswas', 'siswas.id', 'customer_order_siswas.siswa_id')
            ->select('siswas.jenis_kelamin', 'siswas.tingkat_kelas', 'siswas.nama as nama_siswa', 'customer_order_siswas.*')
            ->get();


        $viewData = [
            'data_siswas' => $data_siswas,
            'sj' => $sj,
            'logo' => $this->getlogobase64(),
            'out' => $out,
            'outs' => $outs,
            'allBarangs' => $allBarangs,
            'pengeluaranSummary' => $pengeluaranSummary,
            'rincianKoliBreakdown' => $rincianKoliBreakdown,
            'rincianBarangKategori' => $rincianBarangKategori,
            'checklistBarang' => $checklistBarang,
        ];



        $beritaAcaraPageCount = 0;
        $pengeluaranPageCount = 0;
        if (in_array('surat_jalan', $dokumenDicetak, true)) {
            $pengeluaranPdf = Pdf::loadView('outbound.surat_jalan_customers.pdf', $viewData + [
                'onlyPengeluarans' => true,
            ])->setPaper('A4', 'portrait')->setOptions($pdfOptions);
            $pengeluaranPdf->render();


            $pengeluaranDataSiswaPdf = Pdf::loadView('outbound.surat_jalan_customers.data_siswa', $viewData + [
                'onlyPengeluarans' => true,
            ])->setPaper('A4', 'landscape')->setOptions($pdfOptions);
            $pengeluaranDataSiswaPdf->render();



            $pengeluaranPageCount = $pengeluaranPdf->getDomPDF()->getCanvas()->get_page_count();

            if (in_array('bast', $dokumenDicetak, true)) {
                $beritaAcaraPdf = Pdf::loadView('outbound.surat_jalan_customers.cetak_berita_acara', $viewData)
                    ->setPaper('A4', 'portrait')
                    ->setOptions($pdfOptions);
                $beritaAcaraPdf->render();
                $beritaAcaraPageCount = $beritaAcaraPdf->getDomPDF()->getCanvas()->get_page_count();
            }
        }

        $pdfBinaries = [];
        foreach ($dokumenDicetak as $kunci) {
            [$namaView] = self::DOKUMEN_CETAK[$kunci];
            $dataTambahan = $kunci === 'surat_jalan'
                ? ['pengeluaranPageCount' => $pengeluaranPageCount, 'pageOffset' => $beritaAcaraPageCount]
                : [];

            $orientasi = $kunci === 'data_siswa' ? 'landscape' : 'portrait';

            $docPdf = Pdf::loadView(
                'outbound.surat_jalan_customers.' . $namaView,
                $viewData + $dataTambahan
            )->setPaper('A4', $orientasi)->setOptions($pdfOptions);

            $pdfBinaries[] = $docPdf->output();
        }

        return $this->mergePdfs($pdfBinaries);


        // $documents = [];
        // foreach ($dokumenDicetak as $kunci) {
        //     [$namaView] = self::DOKUMEN_CETAK[$kunci];
        //     $dataTambahan = $kunci === 'surat_jalan'
        //         ? ['pengeluaranPageCount' => $pengeluaranPageCount, 'pageOffset' => $beritaAcaraPageCount]
        //         : [];
        //     $documents[] = view('outbound.surat_jalan_customers.' . $namaView, $viewData + $dataTambahan)->render();
        // }

        // $html = $this->combinePdfHtml($documents);

        // $akhiranFile = $dokumen === 'all' ? '' : '-' . self::DOKUMEN_CETAK[$dokumen][1];
        // $filename = 'SJC-' . ($sj->nomor_surat_jalan ?: $sj->id) . $akhiranFile . '.pdf';
        // $pdf = Pdf::loadHTML($html)->setPaper('A4', 'portrait')->setOptions($pdfOptions);

        // return $pdf->stream($filename);
    }

    private function combinePdfHtml(array $documents): string
    {
        $styles = [];
        $bodies = [];

        foreach ($documents as $index => $html) {
            if (preg_match_all('/<style\b[^>]*>(.*?)<\/style>/is', $html, $matches)) {
                $styles[] = implode("\n", $matches[1]);
            }

            if (preg_match('/<body\b[^>]*>(.*?)<\/body>/is', $html, $bodyMatch)) {
                $body = trim($bodyMatch[1]);
            } else {
                $body = trim($html);
            }

            if ($index > 0) {
                $body = '<div style="page-break-before: always;"></div>' . $body;
            }

            $bodies[] = $body;
        }

        return '<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Jalan Customer</title>
    <style>' . implode("\n", $styles) . '</style>
</head>
<body>
' . implode("\n", $bodies) . '
</body>
</html>';
    }

    /**
     * Sumber data checklist barang: customer order milik surat jalan.
     * Bila surat jalan belum terhubung ke customer order, ambil lewat pengeluarannya.
     */
    private function resolveChecklistCustomerOrder(SuratJalanCustomer $suratJalan, $pengeluarans): ?CustomerOrder
    {
        $customerOrder = $suratJalan->customerOrder;

        if (! $customerOrder) {
            $customerOrder = collect($pengeluarans)
                ->map(fn(Pengeluaran $pengeluaran) => $pengeluaran->customerOrder)
                ->filter()
                ->first();
        }

        if ($customerOrder) {
            $customerOrder->loadMissing(['barangs.barang']);
        }

        return $customerOrder;
    }

    /**
     * Kelompokkan barang untuk halaman Checklist Barang: satu tabel per kategori barang,
     * berisi total kategori lalu detail variannya (mis. panjang/pendek) per ukuran.
     * Tingkat sekolah hanya ditulis bila dalam satu order ada lebih dari satu tingkat.
     *
     * @return array<int, array{kategori: string, total: int, groups: array<int, array{label: string, total: int, rows: array<int, array{ukuran: string, qty: int}>}>}>
     */
    private function buildChecklistBarang($sourceItems): array
    {
        $items = collect($sourceItems);
        $parents = $items->whereNull('parent_id');
        if ($parents->isEmpty()) {
            $parents = $items;
        }
        $childrenByParent = $items->whereNotNull('parent_id')->groupBy('parent_id');

        $flat = [];
        foreach ($parents as $item) {
            $barang = $item->barang;
            if (! $barang) {
                continue;
            }

            $children = $childrenByParent->get($item->id) ?? collect();
            $qty = $children->count() > 0 ? (int) $children->sum('qty') : (int) ($item->qty ?? 0);
            if ($qty <= 0) {
                continue;
            }

            $flat[] = ['barang' => $barang, 'qty' => $qty];
        }

        if ($flat === []) {
            return [];
        }

        $categoryIds = collect($flat)
            ->map(fn($row) => $row['barang']->kategori_barang_id)
            ->filter()
            ->unique()
            ->values();
        $categoryNameMap = $this->applyPenyediaScope(KategoriBarang::whereIn('id', $categoryIds), request()->user())
            ->pluck('nama_kategori_barang', 'id');

        $parsed = [];
        foreach ($flat as $row) {
            $kategoriNama = (string) ($categoryNameMap->get($row['barang']->kategori_barang_id) ?? '');
            $parsed[] = $this->parseChecklistNamaBarang((string) $row['barang']->nama_barang, $kategoriNama)
                + ['qty' => $row['qty'], 'kategori' => $kategoriNama !== '' ? $kategoriNama : 'Lainnya'];
        }

        $multiTingkat = collect($parsed)->pluck('tingkat')->filter()->unique()->count() > 1;

        $groups = [];
        foreach ($parsed as $item) {
            $label = $item['base_label'];
            if ($multiTingkat && $item['tingkat']) {
                $label = trim($label . ' ' . $item['tingkat']);
            }

            $key = $item['kategori'] . '||' . $label;
            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'kategori' => $item['kategori'],
                    'label' => $label,
                    'total' => 0,
                    'rows' => [],
                ];
            }

            $ukuran = $item['ukuran'];
            if (! isset($groups[$key]['rows'][$ukuran])) {
                $groups[$key]['rows'][$ukuran] = ['ukuran' => $ukuran, 'qty' => 0];
            }
            $groups[$key]['rows'][$ukuran]['qty'] += $item['qty'];
            $groups[$key]['total'] += $item['qty'];
        }

        $groups = array_values($groups);
        foreach ($groups as &$group) {
            $rows = array_values($group['rows']);
            usort($rows, function (array $a, array $b) {
                return $this->checklistUkuranOrder($a['ukuran']) <=> $this->checklistUkuranOrder($b['ukuran']);
            });
            $group['rows'] = $rows;
        }
        unset($group);

        usort($groups, function (array $a, array $b) {
            return [$a['kategori'], $a['label']] <=> [$b['kategori'], $b['label']];
        });

        $perKategori = [];
        foreach ($groups as $group) {
            $kategori = $group['kategori'];
            if (! isset($perKategori[$kategori])) {
                $perKategori[$kategori] = ['kategori' => $kategori, 'total' => 0, 'groups' => []];
            }
            $perKategori[$kategori]['total'] += $group['total'];
            $perKategori[$kategori]['groups'][] = [
                'label' => $group['label'],
                'total' => $group['total'],
                'rows' => $group['rows'],
            ];
        }

        return array_values($perKategori);
    }

    /**
     * Pecah nama barang (mis. "BAJU SMA - PANJANG - UK. L") menjadi
     * label barang, tingkat sekolah, dan ukuran.
     *
     * @return array{base_label: string, tingkat: ?string, ukuran: string}
     */
    private function parseChecklistNamaBarang(string $namaBarang, string $kategoriNama): array
    {
        $nama = trim(preg_replace('/\s+/', ' ', $namaBarang));

        $ukuran = '';
        $descParts = [];
        foreach (preg_split('/\s+-\s+/', $nama) as $segment) {
            $segment = trim($segment);
            if ($segment === '') {
                continue;
            }
            if (preg_match('/^UK\.?\s*(.+)$/i', $segment, $match)) {
                $ukuran = trim($match[1]);

                continue;
            }
            $descParts[] = $segment;
        }

        $desc = strtoupper(implode(' ', $descParts));

        $tingkat = null;
        if (preg_match('/\b(PAUD|SMK|SMP|SMA|SLB|MTS|SD|MI|MA|TK)\b/', $desc, $match)) {
            $tingkat = $match[1];
            $desc = preg_replace('/\b' . preg_quote($tingkat, '/') . '\b/', ' ', $desc, 1);
        }

        $kategoriNama = trim($kategoriNama);
        if ($kategoriNama !== '') {
            $desc = preg_replace('/\b' . preg_quote(strtoupper($kategoriNama), '/') . '\b/', ' ', (string) $desc, 1);
        }
        $desc = trim(preg_replace('/\s+/', ' ', (string) $desc));

        $baseLabel = trim(
            ($kategoriNama !== '' ? Str::title(strtolower($kategoriNama)) : '')
                . ' '
                . ($desc !== '' ? Str::title(strtolower($desc)) : '')
        );
        if ($baseLabel === '') {
            $baseLabel = Str::title(strtolower($nama));
        }

        return [
            'base_label' => $baseLabel,
            'tingkat' => $tingkat,
            'ukuran' => $ukuran !== '' ? strtoupper($ukuran) : '-',
        ];
    }

    /**
     * Urutan tampil ukuran: tanpa ukuran, ukuran huruf (XS..5XL), lalu ukuran angka.
     *
     * @return array{0: int, 1: float, 2: string}
     */
    private function checklistUkuranOrder(string $ukuran): array
    {
        $ukuran = strtoupper(trim($ukuran));
        if ($ukuran === '' || $ukuran === '-') {
            return [0, 0.0, ''];
        }

        $urutanHuruf = [
            'XXS' => 1,
            '2XS' => 1,
            'XS' => 2,
            'S' => 3,
            'M' => 4,
            'L' => 5,
            'XL' => 6,
            'XXL' => 7,
            '2XL' => 7,
            'XXXL' => 8,
            '3XL' => 8,
            '4XL' => 9,
            '5XL' => 10,
            '6XL' => 11,
        ];
        if (isset($urutanHuruf[$ukuran])) {
            return [1, (float) $urutanHuruf[$ukuran], $ukuran];
        }

        if (is_numeric($ukuran)) {
            return [2, (float) $ukuran, $ukuran];
        }

        return [3, 0.0, $ukuran];
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $sj = $this->applyPenyediaScope(SuratJalanCustomer::query())
            ->with(['customer', 'customerOrder'])
            ->findOrFail($id);
        $outs = $this->resolvePengeluaransForSuratJalan($sj, [
            'barangs' => fn($q) => $q->orderBy('id'),
            'barangs.children.varianBarang',
            'barangs.barang:id,kode_barang,nama_barang,satuan',
        ]);
        $kurirs = Kurir::query()
            ->when(true, function ($query) {

                $user = request()->user();
                if ($user->penyedia_id != null) {
                    $query->where('kurirs.penyedia_id', request()->user()->penyedia_id);
                }
            })
            ->leftJoin('ekspedisis', 'ekspedisis.id', '=', 'kurirs.ekspedisi_id')
            ->orderBy('kurirs.nama_kurir')
            ->selectRaw("kurirs.id, CONCAT(kurirs.nama_kurir, ' - ', COALESCE(ekspedisis.nama_ekspedisi, '')) AS nama_kurir")
            ->get();

        return view('outbound.surat_jalan_customers.edit', compact('sj', 'kurirs', 'outs'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $sj = $this->applyPenyediaScope(SuratJalanCustomer::query())->findOrFail($id);
        if ($sj->status_pengiriman === 'verified') {
            return back()->withInput()->with('error', 'Tidak bisa mengubah dokumen yang sudah diverifikasi.');
        }
        foreach (['nomor_surat_jalan'] as $f) {
            if ($request->$f === '') {
                $request->merge([$f => null]);
            }
        }
        $v = Validator::make($request->all(), [
            'nomor_surat_jalan' => ['nullable', 'string', 'max:190', \App\Support\ProyekAktif::unique('surat_jalan_customers', 'nomor_surat_jalan')->ignore($sj->id)],
            'tanggal' => ['required', 'date'],
            'kurir_id' => ['required', 'exists:kurirs,id'],
            'ongkos_kirim' => ['required'],

            'rincian_koli' => ['nullable'],
            'catatan' => ['nullable'],
            'jumlah_koli' => ['nullable', 'integer', 'min:0'],
            'jumlah_karung' => ['nullable', 'integer', 'min:0'],
            'jumlah_kardus' => ['nullable', 'integer', 'min:0'],
        ]);
        if ($v->fails()) {
            return back()->withErrors($v)->withInput()->with('error', 'Gagal mengubah Surat Jalan.');
        }
        try {
            DB::beginTransaction();

            $ongkos_kirim = (int) preg_replace('/\D/', '', Str::before($request->ongkos_kirim, ','));

            $kurir = Kurir::find($request->kurir_id);
            $sj->nomor_surat_jalan = $request->nomor_surat_jalan ?: $sj->nomor_surat_jalan;
            $sj->tanggal = $request->tanggal;
            $sj->tanggal_indonesia = Carbon::parse($request->tanggal)->timezone(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->translatedFormat('d/m/Y');
            $sj->kurir_id = $request->kurir_id;
            $sj->nama_kurir = optional($kurir)->nama_kurir;

            $sj->rincian_koli = $request->rincian_koli ?? '';
            $sj->catatan = $request->catatan;
            $sj->ongkos_kirim = $ongkos_kirim;
            $sj->jumlah_koli = (int) ($request->jumlah_koli ?? $sj->jumlah_koli ?? 0);
            $sj->jumlah_karung = (int) ($request->jumlah_karung ?? 0);
            $sj->jumlah_kardus = (int) ($request->jumlah_kardus ?? 0);
            $sj->last_updated_by = Auth::id();
            $sj->save();
            DB::commit();

            return redirect()->route('surat_jalan_customers.index')->with('success', 'Surat Jalan berhasil diperbarui.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Gagal memperbarui Surat Jalan: ' . $e->getMessage());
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

        $sj = $this->applyPenyediaScope(SuratJalanCustomer::query())->findOrFail($id);

        if ($sj->status_pengiriman === 'verified') {
            $message = 'Tidak bisa mengubah dokumen yang sudah diverifikasi.';
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['ok' => false, 'message' => $message], 422);
            }

            return back()->with('error', $message);
        }

        $sj->jumlah_koli = (int) $request->jumlah_koli;
        $sj->last_updated_by = Auth::id();
        $sj->save();

        $message = 'Jumlah koli Surat Jalan "' . $sj->nomor_surat_jalan . '" berhasil diperbarui.';

        if ($request->expectsJson() || $request->ajax()) {
            session()->flash('success', $message);

            return response()->json([
                'ok' => true,
                'message' => $message,
                'print_url' => route('surat_jalan_customers.print_label_koli', $sj->id),
            ]);
        }

        return back()->with('success', $message);
    }

    public function complete(Request $request, string $id)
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

            $sj = $this->applyPenyediaScope(SuratJalanCustomer::query())
                ->lockForUpdate()
                ->findOrFail($id);

            if ($sj->status_pengiriman !== 'verified' || $sj->is_verifikasi != 1) {
                DB::rollBack();

                return back()->withInput()->with('error', 'Surat Jalan harus diverifikasi sebelum diselesaikan.');
            }

            if ($sj->is_terima) {
                DB::rollBack();

                return back()->with('error', 'Pengiriman ini sudah diselesaikan.');
            }

            // Anggota cetak gabungan ikut diselesaikan, jadi semuanya harus sudah diverifikasi.
            $anggotaBelumVerifikasi = $this->gabungan->anggotaBelumVerifikasi($sj);
            if ($anggotaBelumVerifikasi->isNotEmpty()) {
                DB::rollBack();

                return back()->withInput()->with('error', 'Surat Jalan gabungan belum diverifikasi: '
                    . $anggotaBelumVerifikasi->pluck('nomor_surat_jalan')->implode(', ')
                    . '. Verifikasi dulu sebelum menyelesaikan pengiriman.');
            }

            $sekarang = now();
            $dataPenerimaan = [
                'nama_penerima' => $validated['nama_penerima'],
                'nama_jabatan_penerima' => $validated['jabatan_penerima'],
                'nomor_hp_penerima' => $validated['nomor_hp_penerima'],
                'is_terima' => true,
                'tanggal_terkirim' => $sekarang,
                'tanggal_terima' => $sekarang,
            ];
            $sj->fill($dataPenerimaan);
            $sj->last_updated_by = Auth::id();
            $sj->save();

            $mediaBaru = [];
            foreach ($request->file('photos') as $photo) {
                $path = $photo->store('media/pengiriman', 'public');
                $storedPaths[] = $path;

                $mediaBaru[] = $sj->media()->create([
                    'collection' => 'pengiriman',
                    'disk' => 'public',
                    'path' => $path,
                    'original_name' => $photo->getClientOriginalName(),
                    'mime_type' => $photo->getClientMimeType(),
                    'size' => $photo->getSize(),
                ]);
            }

            foreach ($request->file('pdfs') as $pdf) {
                $path = $pdf->store('media/pengiriman_pdf', 'public');
                $storedPaths[] = $path;

                $mediaBaru[] = $sj->media()->create([
                    'collection' => 'pengiriman_pdf',
                    'disk' => 'public',
                    'path' => $path,
                    'original_name' => $pdf->getClientOriginalName(),
                    'mime_type' => $pdf->getMimeType(),
                    'size' => $pdf->getSize(),
                ]);
            }

            $this->gabungan->selesaikanAnggota($sj, $dataPenerimaan, $mediaBaru, Auth::id());

            DB::commit();

            return redirect()
                ->route('surat_jalan_customers.show', $sj->id)
                ->with('success', 'Pengiriman berhasil diselesaikan.');
        } catch (\Throwable $e) {
            DB::rollBack();

            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            return back()->withInput()->with('error', 'Gagal menyelesaikan pengiriman: ' . $e->getMessage());
        }
    }

    /**
     * Halaman upload dokumen tambahan (gambar / PDF).
     * Selalu terbuka, walaupun surat jalan sudah diverifikasi atau sudah selesai.
     */
    public function dokumenTambahan(string $id)
    {
        $sj = $this->applyPenyediaScope(SuratJalanCustomer::query())
            ->with(['customer', 'customerOrder', 'dokumenTambahans'])
            ->findOrFail($id);

        return view('outbound.surat_jalan_customers.dokumen_tambahan', compact('sj'));
    }

    public function storeDokumenTambahan(Request $request, string $id)
    {
        $request->validate([
            'dokumen' => ['required', 'array', 'min:1'],
            'dokumen.*' => ['required', 'file', 'mimes:jpeg,jpg,png,heic,webp,pdf', 'max:10240'],
        ], [
            'dokumen.required' => 'Minimal satu dokumen wajib dipilih.',
            'dokumen.min' => 'Minimal satu dokumen wajib dipilih.',
            'dokumen.*.file' => 'Dokumen harus berupa file.',
            'dokumen.*.mimes' => 'Format dokumen harus jpg, jpeg, png, heic, webp, atau pdf.',
            'dokumen.*.max' => 'Ukuran setiap dokumen maksimal 10 MB.',
        ]);

        $storedPaths = [];

        try {
            DB::beginTransaction();

            $sj = $this->applyPenyediaScope(SuratJalanCustomer::query())->findOrFail($id);

            $jumlah = 0;
            foreach ($request->file('dokumen') as $file) {
                $path = $file->store('media/dokumen_tambahan', 'public');
                $storedPaths[] = $path;

                $sj->media()->create([
                    'collection' => 'dokumen_tambahan',
                    'disk' => 'public',
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getClientMimeType(),
                    'size' => $file->getSize(),
                ]);
                $jumlah++;
            }

            DB::commit();

            return redirect()
                ->route('surat_jalan_customers.dokumen_tambahan', $sj->id)
                ->with('success', $jumlah . ' dokumen tambahan berhasil diunggah.');
        } catch (\Throwable $e) {
            DB::rollBack();

            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            return back()->withInput()->with('error', 'Gagal mengunggah dokumen tambahan: ' . $e->getMessage());
        }
    }

    public function destroyDokumenTambahan(string $id, string $mediaId)
    {
        try {
            $sj = $this->applyPenyediaScope(SuratJalanCustomer::query())->findOrFail($id);

            $media = $sj->media()
                ->where('collection', 'dokumen_tambahan')
                ->findOrFail($mediaId);

            $path = $media->path;
            $media->deleted_by = Auth::id();
            $media->save();
            $media->delete();

            if ($path) {
                Storage::disk($media->disk ?: 'public')->delete($path);
            }

            return redirect()
                ->route('surat_jalan_customers.dokumen_tambahan', $sj->id)
                ->with('success', 'Dokumen tambahan berhasil dihapus.');
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menghapus dokumen tambahan: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::beginTransaction();
            $sj = $this->applyPenyediaScope(SuratJalanCustomer::query())->findOrFail($id);
            if ($sj->status_pengiriman === 'verified') {
                DB::rollBack();

                return response()->json(['success' => false, 'message' => 'Surat Jalan sudah diverifikasi'], 500);
            }
            $nomor = $sj->nomor_surat_jalan;
            $pengeluaranIds = $sj->pengeluarans()->pluck('pengeluarans.id');
            $this->gabungan->lepasSaatDihapus($sj, Auth::id());
            $sj->deleted_by = Auth::id();
            $sj->save();
            $sj->pengeluarans()->detach();
            $remainingPengeluaranIds = DB::table('surat_jalan_customer_pengeluaran as pivot')
                ->join('surat_jalan_customers as sj', 'sj.id', '=', 'pivot.surat_jalan_customer_id')
                ->whereIn('pivot.pengeluaran_id', $pengeluaranIds)
                ->whereNull('sj.deleted_at')
                ->pluck('pivot.pengeluaran_id')
                ->unique();
            Pengeluaran::query()
                ->whereIn('id', $pengeluaranIds)
                ->whereNotIn('id', $remainingPengeluaranIds)
                ->update([
                    'is_selesai' => false,
                    'selesai_at' => null,
                    'selesai_by' => null,
                ]);
            $sj->delete();
            DB::commit();

            return response()->json(['success' => true, 'message' => 'Surat Jalan "' . $nomor . '" berhasil dihapus']);
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json(['success' => false, 'message' => 'Gagal menghapus Surat Jalan', 'error' => $e->getMessage()], 500);
        }
    }

    public function verify(Request $request, string $id)
    {
        try {
            $sj = $this->applyPenyediaScope(SuratJalanCustomer::query())->findOrFail($id);
            if ($sj->status_pengiriman === 'verified') {
                return response()->json(['ok' => false, 'message' => 'Surat Jalan sudah diverifikasi.'], 422);
            }
            $sj->status_pengiriman = 'verified';
            $sj->is_verifikasi = 1;
            $sj->save();

            return response()->json(['ok' => true, 'message' => 'Surat Jalan berhasil diverifikasi.', 'data' => ['status_pengiriman' => $sj->status_pengiriman]]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Gagal verifikasi: ' . $e->getMessage()], 500);
        }
    }

    public function unverify(Request $request, string $id)
    {
        try {
            $sj = $this->applyPenyediaScope(SuratJalanCustomer::query())->findOrFail($id);
            if ($sj->status_pengiriman !== 'verified') {
                return response()->json(['ok' => false, 'message' => 'Surat Jalan belum diverifikasi.'], 422);
            }
            $sj->status_pengiriman = null;
            $sj->is_verifikasi = 0;
            $sj->is_terima = false; // enforce: tidak boleh terima jika belum verifikasi
            $sj->save();

            return response()->json(['ok' => true, 'message' => 'Verifikasi Surat Jalan dibatalkan.', 'data' => ['status_pengiriman' => $sj->status_pengiriman]]);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Gagal batalkan verifikasi: ' . $e->getMessage()], 500);
        }
    }

    private function generateNomor(string $prefix = 'SJC'): string
    {
        $prefix = $prefix . '-' . now()->format('Ymd') . '-';
        $last = $this->applyPenyediaScope(SuratJalanCustomer::query())->withTrashed()->where('nomor_surat_jalan', 'like', $prefix . '%')->orderBy('nomor_surat_jalan', 'desc')->value('nomor_surat_jalan');
        $seq = 1;
        if ($last && preg_match('/-(\d{4})$/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    private function resolvePengeluaransForSuratJalan(
        SuratJalanCustomer $suratJalan,
        array $relations
    ) {
        $pengeluarans = $suratJalan->pengeluarans()
            ->with($relations)
            ->orderBy('pengeluarans.tanggal')
            ->orderBy('pengeluarans.id')
            ->get();

        if ($pengeluarans->isNotEmpty()) {
            return $pengeluarans;
        }

        $legacyPengeluaran = null;
        if (! empty($suratJalan->nomor_pengeluaran_barang)) {
            $legacyPengeluaran = $this->applyPenyediaScope(Pengeluaran::query())
                ->with($relations)
                ->where('nomor', $suratJalan->nomor_pengeluaran_barang)
                ->first();
        }

        if (! $legacyPengeluaran && ! empty($suratJalan->pengeluaran_barang_id)) {
            $pengeluaranId = PengeluaranBarang::query()
                ->whereKey($suratJalan->pengeluaran_barang_id)
                ->value('pengeluaran_id');
            if ($pengeluaranId) {
                $legacyPengeluaran = $this->applyPenyediaScope(Pengeluaran::query())
                    ->with($relations)
                    ->find($pengeluaranId);
            }
        }

        return collect([$legacyPengeluaran])->filter()->values();
    }

    /**
     * Surat jalan aktif yang memakai tiap pengeluaran, di-key per pengeluaran_id.
     * Satu pengeluaran hanya boleh dipakai satu surat jalan, walau surat jalannya belum diverifikasi.
     */
    private function suratJalanPemakaiPengeluaran($pengeluaranIds)
    {
        return DB::table('surat_jalan_customer_pengeluaran as pivot')
            ->join('surat_jalan_customers as sj', 'sj.id', '=', 'pivot.surat_jalan_customer_id')
            ->whereIn('pivot.pengeluaran_id', collect($pengeluaranIds)->all())
            ->whereNull('sj.deleted_at')
            ->orderBy('sj.id')
            ->get([
                'pivot.pengeluaran_id',
                'sj.id',
                'sj.nomor_surat_jalan',
                'sj.tanggal',
                'sj.status_pengiriman',
                'sj.is_terima',
            ])
            ->keyBy('pengeluaran_id');
    }

    /**
     * AJAX: Get verified Pengeluaran by customer.
     */
    public function ajaxPengeluaranByCustomer(Request $request)
    {
        $customerId = (int) $request->get('customer_id');
        if (! $customerId) {
            return response()->json(['data' => []]);
        }
        $rows = $this->applyPenyediaScope(Pengeluaran::query())
            ->where('is_verified', true)
            ->where('customer_id', $customerId)
            ->orderBy('tanggal', 'desc')->orderBy('id', 'desc')
            ->limit(250)
            ->get(['id', 'nomor', 'tanggal', 'customer_id', 'nama_customer']);
        $data = $rows->map(function ($p) {
            return [
                'id' => $p->id,
                'nomor' => $p->nomor,
                'tanggal' => optional($p->tanggal)->format('Y-m-d'),
                'tanggal_text' => optional($p->tanggal)->format('d/m/Y'),
                'nama_customer' => $p->nama_customer,
            ];
        });

        return response()->json(['data' => $data]);
    }

    /**
     * AJAX: Get Customer Orders that have verified Pengeluaran for a customer.
     */
    public function ajaxOrdersByCustomer(Request $request)
    {
        $customerId = (int) $request->get('customer_id');
        if (! $customerId) {
            return response()->json(['data' => []]);
        }

        $ordersToEvaluate = $this->applyPenyediaScope(CustomerOrder::query(), $request->user())
            ->where('customer_id', $customerId)
            ->where('is_verified', true)
            ->where(function ($query) {
                $query->where('is_selesai', false)->orWhereNull('is_selesai');
            })
            ->whereNull('selesai_manual')
            ->whereHas('pengeluarans', fn($query) => $query->where('is_verified', true))
            ->get();
        foreach ($ordersToEvaluate as $order) {
            $this->completionService->sync($order, $request->user()?->id);
        }

        $verifiedPengeluaran = fn($query) => $query->where('is_verified', true);
        $availablePengeluaran = fn($query) => $query->where('is_verified', true)
            ->whereDoesntHave('suratJalanCustomers');

        $orders = $this->applyPenyediaScope(CustomerOrder::query(), $request->user())
            ->where('customer_id', $customerId)
            ->withCount([
                'pengeluarans as verified_pengeluarans_count' => $verifiedPengeluaran,
                'pengeluarans as available_pengeluarans_count' => $availablePengeluaran,
            ])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(250)
            ->get(['id', 'nomor', 'tanggal', 'customer_id', 'nama_customer']);

        return response()->json([
            'data' => $orders->map(fn($order) => [
                'id' => $order->id,
                'nomor' => $order->nomor,
                'tanggal' => optional($order->tanggal)->format('Y-m-d'),
                'tanggal_text' => optional($order->tanggal)->format('d/m/Y'),
                'jumlah_pengeluaran' => (int) $order->verified_pengeluarans_count,
                'jumlah_pengeluaran_tersedia' => (int) $order->available_pengeluarans_count,
            ])->values(),
        ]);
    }

    /**
     * AJAX: Get available verified Pengeluaran and their items for an Order.
     */
    public function ajaxOrderPengeluarans(Request $request, string $id)
    {
        $order = $this->applyPenyediaScope(CustomerOrder::query(), $request->user())
            ->findOrFail($id);

        $pengeluarans = $this->applyPenyediaScope(Pengeluaran::query(), $request->user())
            ->with([
                'barangs' => fn($q) => $q->orderBy('id'),
                'barangs.children.varianBarang',
                'barangs.barang:id,kode_barang,nama_barang,satuan',
            ])
            ->where('customer_order_id', $order->id)
            ->where('customer_id', $order->customer_id)
            ->where('is_verified', true)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();
        $suratJalanPemakai = $this->suratJalanPemakaiPengeluaran($pengeluarans->pluck('id'));

        return response()->json([
            'order' => [
                'id' => $order->id,
                'nomor' => $order->nomor,
                'customer_id' => $order->customer_id,
            ],
            'data' => $pengeluarans->map(function ($pengeluaran) use ($suratJalanPemakai) {
                $roots = $pengeluaran->barangs->whereNull('parent_id')->values();
                $suratJalan = $suratJalanPemakai->get($pengeluaran->id);

                return [
                    'id' => $pengeluaran->id,
                    'nomor' => $pengeluaran->nomor,
                    'tanggal' => optional($pengeluaran->tanggal)->format('Y-m-d'),
                    'tanggal_text' => optional($pengeluaran->tanggal)->format('d/m/Y'),
                    'jumlah_koli' => (int) ($pengeluaran->jumlah_koli ?? 0),
                    'surat_jalan' => $suratJalan ? [
                        'id' => (int) $suratJalan->id,
                        'nomor' => $suratJalan->nomor_surat_jalan,
                        'tanggal_text' => $suratJalan->tanggal ? Carbon::parse($suratJalan->tanggal)->format('d/m/Y') : null,
                        'status_label' => $suratJalan->status_pengiriman !== 'verified'
                            ? 'Belum diverifikasi'
                            : ($suratJalan->is_terima ? 'Selesai' : 'Proses Pengiriman'),
                        'url' => route('surat_jalan_customers.show', $suratJalan->id),
                    ] : null,
                    'items' => $roots->map(function ($parent) {
                        return [
                            'barang_id' => $parent->barang_id,
                            'kode_barang' => optional($parent->barang)->kode_barang,
                            'nama_barang' => optional($parent->barang)->nama_barang,
                            'qty' => (int) $parent->qty,
                            'satuan' => $parent->satuan ?: optional($parent->barang)->satuan,
                            'varians' => $parent->children->map(fn($child) => [
                                'barang_varian_id' => $child->barang_varian_id,
                                'nama_varian' => optional($child->varianBarang)->nama_varian,
                                'qty' => (int) $child->qty,
                                'satuan' => $child->satuan ?: ($parent->satuan ?: optional($parent->barang)->satuan),
                            ])->values(),
                        ];
                    })->values(),
                ];
            })->values(),
        ]);
    }

    /**
     * AJAX: Get items of a Pengeluaran (flattened list).
     */
    public function ajaxPengeluaranItems(string $id)
    {
        $out = Pengeluaran::with([
            'barangs' => function ($q) {
                $q->orderBy('id');
            },
            'barangs.children.varianBarang',
            'barangs.barang:id,nama_barang,satuan',
        ])->findOrFail($id);

        $roots = $out->barangs->whereNull('parent_id')->values();
        $items = [];
        foreach ($roots as $p) {
            $items[] = [
                'type' => 'parent',
                'nama_barang' => optional($p->barang)->nama_barang,
                'nama_varian' => null,
                'qty' => (int) $p->qty,
                'satuan' => $p->satuan ?: optional($p->barang)->satuan,
            ];
            foreach ($p->children as $ch) {
                $items[] = [
                    'type' => 'child',
                    'nama_barang' => optional($p->barang)->nama_barang,
                    'nama_varian' => optional($ch->varianBarang)->nama_varian,
                    'qty' => (int) $ch->qty,
                    'satuan' => $ch->satuan ?: ($p->satuan ?: optional($p->barang)->satuan),
                ];
            }
        }

        return response()->json([
            'data' => $items,
            'summary' => [
                'total_items' => count($items),
            ],
        ]);
    }




    public function getlogobase64()
    {
        // Logo yang diunggah di Kelola Proyek; bila belum ada, logo bawaan di bawah.
        if ($logo = \App\Support\ProyekAktif::proyekIdentitas()?->logoDataUri()) {
            return $logo;
        }

        return "data:image/jpeg;base64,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";
    }

    public function printLabelKoli(string $id)
    {
        $sj = $this->applyPenyediaScope(SuratJalanCustomer::query())
            ->with(['customer'])
            ->findOrFail($id);

        $jumlahKoli = (int) ($sj->jumlah_koli ?? 0);
        if ($jumlahKoli < 1) {
            $jumlahKoli = (int) $sj->pengeluarans()->sum('pengeluarans.jumlah_koli');
        }
        if ($jumlahKoli < 1) {
            $jumlahKoli = 1;
        }

        $namaCustomer = $sj->nama_customer ?: (optional($sj->customer)->nama_customer ?: '-');

        $widthMm = 100;
        $heightMm = 100;
        $pt = 72 / 25.4;
        $paper = [0, 0, $widthMm * $pt, $heightMm * $pt];

        $labels = [];
        for ($i = 0; $i < $jumlahKoli; $i++) {
            $labels[] = (object) [
                'urutan' => $i + 1,
            ];
        }

        $filename = 'LABEL-KOLI-' . $sj->nomor_surat_jalan . '.pdf';

        $pdf = Pdf::setOptions([
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true,
            'isPhpEnabled' => true,
        ], true)->setPaper($paper);

        // Font harus terdaftar lebih dulu agar lebar teks bisa diukur.
        $font = $this->registerArialBlack($pdf);
        $layout = $this->hitungLayoutLabelKoli($pdf, $font, $jumlahKoli, $namaCustomer);

        $pdf->loadView('outbound.surat_jalan_customers.label_koli', array_merge([
            'labels' => $labels,
            'sj' => $sj,
            'jumlah_koli' => $jumlahKoli,
            'nama_customer' => $namaCustomer,
        ], $layout));

        return $pdf->stream($filename);
    }

    /**
     * Daftarkan font Arial Black ke DomPDF.
     *
     * DomPDF tidak punya Arial Black bawaan dan @font-face dengan path absolut
     * gagal di Windows (backslash dianggap escape oleh CSS), sehingga font
     * didaftarkan langsung lewat FontMetrics agar konsisten di semua OS.
     *
     * @return string|null path font yang dipakai untuk mengukur teks
     */
    private function registerArialBlack($pdf): ?string
    {
        $fontPath = public_path('fonts/ariblk.ttf');
        if (! is_file($fontPath)) {
            return null;
        }

        $fontMetrics = $pdf->getDomPDF()->getFontMetrics();
        $families = $fontMetrics->getFontFamilies();

        if (! isset($families['arialblack'])) {
            foreach (['normal', 'bold'] as $weight) {
                $fontMetrics->registerFont(
                    ['family' => 'ArialBlack', 'weight' => $weight, 'style' => 'normal'],
                    $fontPath
                );
            }
        }

        return $fontMetrics->getFont('ArialBlack', 'bold')
            ?: $fontMetrics->getFont('ArialBlack', 'normal');
    }

    /**
     * Hitung ukuran font & pemenggalan baris label koli berdasarkan lebar dan
     * tinggi teks yang sebenarnya, supaya isi label tidak pernah terpotong.
     *
     * Tinggi satu baris di DomPDF = getFontHeight() x line-height CSS, bukan
     * sekadar ukuran font, sehingga keduanya ikut diperhitungkan di sini.
     */
    private function hitungLayoutLabelKoli($pdf, ?string $font, int $jumlahKoli, string $namaCustomer): array
    {
        // Rapat ke atas-bawah; nilai < 1 dipakai supaya jarak antar baris tidak melebar.
        $lineHeight = 0.8;

        $default = [
            'koli_font_pt' => 95,
            'nama_font_pt' => 18,
            'nama_lines' => [trim($namaCustomer)],
            'line_height' => $lineHeight,
        ];

        if ($font === null) {
            return $default;
        }

        $fontMetrics = $pdf->getDomPDF()->getFontMetrics();

        // Area teks di dalam label 100 x 100 mm (dikurangi padding tepi).
        $lebarPt = (100 - 10) / 25.4 * 72;   // padding kiri/kanan 5 mm
        $tinggiPt = (100 - 8) / 25.4 * 72;   // padding atas/bawah 4 mm
        $jarakPt = 10;                       // jarak angka ke nama sekolah

        // Rasio tinggi baris terhadap ukuran font, diambil dari metrik font asli.
        $rasioBaris = $fontMetrics->getFontHeight($font, 100) / 100 * $lineHeight;

        $lebarPer1Pt = static function (string $teks) use ($fontMetrics, $font): float {
            return $teks === '' ? 0.0 : (float) $fontMetrics->getTextWidth($teks, $font, 1);
        };

        // Semua label memakai ukuran angka yang sama, jadi dipatok dari kombinasi terlebar.
        $contohKoli = $jumlahKoli . '/' . $jumlahKoli;
        $lebarKoli = $lebarPer1Pt($contohKoli);
        $koliFontPt = $lebarKoli > 0 ? $lebarPt / $lebarKoli : 95.0;

        // Angka maksimal memakai 55% tinggi label, sisanya jatah nama sekolah.
        $koliFontPt = min($koliFontPt, ($tinggiPt * 0.55) / $rasioBaris);

        $sisaTinggiPt = $tinggiPt - ($koliFontPt * $rasioBaris) - $jarakPt;

        // Nama sekolah dipatok maksimal 2:1 terhadap angka koli (koli 2x lebih besar),
        // supaya angka koli tetap paling dominan di label. Hanya diperkecil lagi
        // kalau nama sekolahnya sangat panjang dan tidak muat di sisa tinggi label.
        $rasioNamaKoli = 0.5;
        $targetNamaFontPt = (int) floor($koliFontPt * $rasioNamaKoli);

        $kata = preg_split('/\s+/', trim($namaCustomer), -1, PREG_SPLIT_NO_EMPTY) ?: ['-'];
        $namaFontPt = 8.0;
        $namaLines = [trim($namaCustomer)];

        for ($ukuran = max($targetNamaFontPt, 8); $ukuran >= 8; $ukuran--) {
            $baris = $this->pecahBarisTeks($kata, $lebarPer1Pt, $lebarPt, $ukuran);
            if ($baris === null) {
                continue; // ada kata yang lebih lebar dari label pada ukuran ini
            }

            if (count($baris) * $ukuran * $rasioBaris <= $sisaTinggiPt) {
                $namaFontPt = (float) $ukuran;
                $namaLines = $baris;
                break;
            }
        }

        return [
            'koli_font_pt' => round($koliFontPt, 1),
            'nama_font_pt' => round($namaFontPt, 1),
            'nama_lines' => $namaLines,
            'line_height' => $lineHeight,
        ];
    }

    /**
     * Pecah kata menjadi baris yang muat pada lebar tertentu.
     * Mengembalikan null bila ada kata yang tidak muat dalam satu baris.
     *
     * @param  array<int, string>  $kata
     * @return array<int, string>|null
     */
    private function pecahBarisTeks(array $kata, callable $lebarPer1Pt, float $lebarPt, int $ukuran): ?array
    {
        $baris = [];
        $sekarang = '';

        foreach ($kata as $item) {
            if ($lebarPer1Pt($item) * $ukuran > $lebarPt) {
                return null;
            }

            $gabung = $sekarang === '' ? $item : $sekarang . ' ' . $item;
            if ($lebarPer1Pt($gabung) * $ukuran <= $lebarPt) {
                $sekarang = $gabung;
                continue;
            }

            $baris[] = $sekarang;
            $sekarang = $item;
        }

        if ($sekarang !== '') {
            $baris[] = $sekarang;
        }

        return $baris ?: ['-'];
    }

    /**
     * Gabungkan beberapa PDF (binary string) jadi satu PDF, mempertahankan
     * ukuran & orientasi asli tiap halaman (portrait/landscape campur aman).
     */
    private function mergePdfs(array $pdfBinaries): string
    {
        $fpdi = new Fpdi();
        $tmpFiles = [];

        try {
            foreach ($pdfBinaries as $binary) {
                $tmpFile = tempnam(sys_get_temp_dir(), 'sjc_pdf_');
                file_put_contents($tmpFile, $binary);
                $tmpFiles[] = $tmpFile;

                $pageCount = $fpdi->setSourceFile($tmpFile);
                for ($i = 1; $i <= $pageCount; $i++) {
                    $tplId = $fpdi->importPage($i);
                    $size = $fpdi->getTemplateSize($tplId);
                    $orientation = $size['width'] > $size['height'] ? 'L' : 'P';

                    $fpdi->AddPage($orientation, [$size['width'], $size['height']]);
                    $fpdi->useTemplate($tplId);
                }
            }

            return $fpdi->Output('S'); // 'S' = return as string
        } finally {
            foreach ($tmpFiles as $file) {
                @unlink($file);
            }
        }
    }
}
