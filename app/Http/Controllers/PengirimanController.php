<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use App\Models\SuratJalanCustomer;
use App\Models\Kurir;
use App\Models\Proyek;
use App\Models\User;
use Illuminate\Container\Attributes\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Services\SuratJalanGabunganService;
use App\Support\ExpiredCsrfResponder;
use App\Support\KurirPinGate;
use App\Support\ProyekAktif;

class PengirimanController extends Controller
{
    /**
     * Jumlah foto bukti yang wajib diunggah kurir.
     */
    private const MIN_FOTO_BUKTI = 2;

    /**
     * Pesan validasi form kurir. Aplikasi belum punya terjemahan, jadi tanpa
     * ini kurir melihat pesan bawaan Laravel yang berbahasa Inggris.
     */
    private const PESAN_VALIDASI = [
        'required' => ':attribute wajib diisi.',
        'string' => ':attribute harus berupa teks.',
        'max' => [
            'string' => ':attribute maksimal :max karakter.',
            'file' => ':attribute maksimal :max KB.',
            'numeric' => ':attribute maksimal :max.',
            'array' => ':attribute maksimal :max isian.',
        ],
        'images.*.mimes' => 'Foto ke-:position harus berformat JPG, PNG, WEBP, atau HEIC.',
        'photos.*.mimes' => 'Foto ke-:position harus berformat JPG, PNG, WEBP, atau HEIC.',
        'images.*.max' => 'Foto ke-:position terlalu besar (maksimal 20 MB).',
        'photos.*.max' => 'Foto ke-:position terlalu besar (maksimal 20 MB).',
        'images.*.uploaded' => 'Foto ke-:position gagal terunggah ke server. Kirim ulang; kalau tetap gagal, ambil ulang fotonya.',
        'photos.*.uploaded' => 'Foto ke-:position gagal terunggah ke server. Kirim ulang; kalau tetap gagal, ambil ulang fotonya.',
    ];

    private const NAMA_KOLOM = [
        'nama_penerima' => 'Nama penerima',
        'jabatan_penerima' => 'Jabatan penerima',
        'nomor_hp_penerima' => 'Nomor HP penerima',
        'nama_kepala' => 'Nama kepala sekolah',
        'nomor_hp_kepala' => 'Nomor HP kepala sekolah',
        'latitude' => 'Lokasi GPS',
        'longitude' => 'Lokasi GPS',
    ];

    public function __construct(
        private SuratJalanGabunganService $gabungan
    ) {
        // $this->middleware(['auth', 'verified']);
    }

    public function index(Request $request)
    {

        $error_message_custom = "";
        $user = $request->user();

        $filter = $request->get('filter', 'all'); // all|pending|completed
        $search = trim((string) $request->get('search', ''));

        $nomor = trim((string) $request->get('nomor', ''));

        // Map user -> kurir (by name) jika ada
        $kurirId = $request->get('kurir_id');
        if (!$kurirId && $user && $user->name) {
            $kurirId = Kurir::where('nama_kurir', $user->name)->value('id');
        }

        $baseQ = SuratJalanCustomer::query()
            ->with(['customer:id,alamat,nama_customer']);
        if ($kurirId) $baseQ->where('kurir_id', $kurirId);


        if ($nomor != '') {
            $baseQ->where('nomor_surat_jalan', $nomor);
        }

        // Chip counts (tanpa search)
        $allCount = (clone $baseQ)->count();
        $pendingCount = (clone $baseQ)->where(function ($q) {
            $q->whereNull('is_terima')->orWhere('is_terima', false);
        })->count();
        $completedCount = (clone $baseQ)->where('is_terima', true)->count();

        // Listing query (dengan search + filter)
        $q = clone $baseQ;
        if ($search !== '') {
            $q->where(function ($qq) use ($search) {
                $qq->where('nomor_surat_jalan', 'like', "%{$search}%")
                    ->orWhere('nomor_pengeluaran_barang', 'like', "%{$search}%")
                    ->orWhere('nama_customer', 'like', "%{$search}%");
            });
        }
        if ($filter === 'pending') {
            $q->where(function ($qq) {
                $qq->whereNull('is_terima')->orWhere('is_terima', false);
            });
        } elseif ($filter === 'completed') {
            $q->where('is_terima', true);
        }

        $items = $q->orderBy('tanggal', 'desc')->orderBy('id', 'desc')->limit(100)->get();


        if ($items->count()  == 1 && $nomor != '') {
            // return redirect('/')
            return redirect()->route('pengiriman.edit', ['id' => $items->first()->id]);
        }


        if ($items->count()  < 1 && $nomor != '') {

            $error_message_custom = 'Nomor Surat Jalan Tidak ditemukan';
            // return "masuk";
            // return redirect('/')
            // return redirect()->route('pengiriman.index')->with('error', 'Nomor Surat Jalan Tidak ditemukan');
        }


        // Map to shipments structure expected by the blade
        $shipments = $items->map(function ($sj) {
            $statusKey = $sj->is_terima ? 'completed' : 'pending';
            $statusLabel = $sj->is_terima ? 'Selesai' : 'Belum Diantar';
            $statusClass = $sj->is_terima ? 'success' : 'danger';
            return [
                'id' => $sj->id,
                'recipient' => $sj->nama_customer ?? optional($sj->customer)->nama_customer ?? '-',
                'code' => $sj->nomor_surat_jalan ?? $sj->nomor_pengeluaran_barang ?? $sj->id,
                'district' => '',
                'address' => optional($sj->customer)->alamat ?? '-',
                'status_key' => $statusKey,
                'status_label' => $statusLabel,
                'status_class' => $statusClass,
            ];
        })->values();

        // return [
        //     'shipments' => $shipments,
        //     'filter' => $filter,
        //     'search' => $search,
        //     'allCount' => $allCount,
        //     'pendingCount' => $pendingCount,
        //     'completedCount' => $completedCount,
        //     'error_message_custom'=> $error_message_custom
        // ];

        return view('pengiriman.index', [
            'shipments' => $shipments,
            'filter' => $filter,
            'search' => $search,
            'allCount' => $allCount,
            'pendingCount' => $pendingCount,
            'completedCount' => $completedCount,
            'error_message_custom' => $error_message_custom
        ]);
    }

    public function terima(Request $request, string $id)
    {
        try {
            DB::beginTransaction();
            $sj = SuratJalanCustomer::findOrFail($id);

            if ($sj->is_terima == 1) {
                DB::rollBack();
                return response()->json(['ok' => false, 'message' => 'Dokumen belum diverifikasi'], 422);
            }


            if ($sj->is_verifikasi !== 1) {
                DB::rollBack();
                return response()->json(['ok' => false, 'message' => 'Dokumen belum diverifikasi'], 422);
            }

            $anggotaBelumVerifikasi = $this->gabungan->anggotaBelumVerifikasi($sj);
            if ($anggotaBelumVerifikasi->isNotEmpty()) {
                DB::rollBack();
                return response()->json(['ok' => false, 'message' => 'Surat jalan gabungan belum diverifikasi: '
                    . $anggotaBelumVerifikasi->pluck('nomor_surat_jalan')->implode(', ')], 422);
            }

            $sj->is_terima = true;
            $sj->save();
            $this->gabungan->selesaikanAnggota($sj, ['is_terima' => true]);
            DB::commit();
            return response()->json(['ok' => true, 'message' => 'Pengiriman dikonfirmasi selesai']);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['ok' => false, 'message' => 'Gagal konfirmasi: ' . $e->getMessage()], 500);
        }
    }


    public function profil_kurir_index(Request $request)
    {
        $user = $request->user();
        // Cari Kurir berdasarkan username (no_wa) terlebih dahulu, fallback ke nama_kurir
        $kurir = null;
        if ($user) {
            $q = Kurir::query()->with('ekspedisi');
            if (!empty($user->username)) {
                $kurir = (clone $q)->where('no_wa', $user->username)->first();
            }
            if (!$kurir && !empty($user->name)) {
                $kurir = (clone $q)->where('nama_kurir', $user->name)->first();
            }
        }

        return view('pengiriman.profil', [
            'user' => $user,
            'kurir' => $kurir,
        ]);
    }



    public function profil_kurir_post(Request $request)
    {
        $user = $request->user();
        $validator = Validator::make($request->all(), [
            'old_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'old_password.required' => 'Password lama wajib diisi',
            'password.required' => 'Password baru wajib diisi',
            'password.min' => 'Password baru minimal 6 karakter',
            'password.confirmed' => 'Konfirmasi password baru tidak sama',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput()->with('error', $validator->errors()->first());
        }

        if (!Hash::check($request->old_password, $user->password)) {
            return redirect()->back()->withInput()->with('error', 'Password lama tidak sesuai');
        }

        try {
            DB::beginTransaction();
            $user->update(['password' => $request->password]); // hashed cast on model
            DB::commit();
            return redirect()->route('profil_kurir.index')->with('success', 'Password berhasil diperbarui');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memperbarui password: ' . $e->getMessage());
        }
    }

    /**
     * Halaman PIN untuk kurir yang masuk dari hasil scan QR surat jalan.
     */
    public function pinForm(Request $request)
    {
        // Alamat tujuan boleh datang lewat query "next". Dipakai ketika token
        // CSRF kedaluwarsa: session lamanya sudah hilang, jadi tujuannya
        // dititipkan di URL supaya tetap bisa dilanjutkan setelah PIN benar.
        $next = ExpiredCsrfResponder::sanitizeUrl($request, $request->query('next'));

        if ($next) {
            KurirPinGate::setIntended($request, $next);
        }

        // PIN yang diminta: PIN proyek surat jalan yang dituju (null = belum ada tujuan).
        $tujuan = $next ?: KurirPinGate::peekIntended($request);
        $kunciTujuan = KurirPinGate::kunciDariUrl($tujuan);

        // User yang sudah login, atau sesi yang sudah lolos PIN proyek itu, tidak perlu
        // mengetik apa-apa lagi.
        if ($request->user() || KurirPinGate::passed($request, $kunciTujuan)) {
            return $this->afterPin($request);
        }

        return response()
            ->view('pengiriman.pin', [
                'pinLength' => 6,
                'pinConfigured' => $kunciTujuan !== null ? KurirPinGate::pinUntukKunci($kunciTujuan) !== null : KurirPinGate::adaPin(),
                'next' => $tujuan,
                'notice' => $request->session()->get('pin_notice'),
            ])
            // Halaman ini membawa token CSRF. Jangan sampai salinan lamanya
            // dipakai ulang dari cache browser (tombol back / bfcache), karena
            // tokennya sudah tidak cocok lagi dengan session yang baru.
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    /**
     * Detak jantung sesi kurir.
     *
     * Halaman pengiriman memanggil ini berkala supaya (1) session tidak mati
     * saat kurir lama mengisi form dan (2) token CSRF di halaman selalu segar.
     * Karena GET, permintaan ini sendiri tidak pernah kena pemeriksaan CSRF.
     */
    public function sesi(Request $request)
    {
        $aktif = $request->user() !== null || KurirPinGate::passed($request);

        return response()->json([
            'ok' => $aktif,
            'pin_ok' => $aktif,
            'token' => csrf_token(),
            'redirect' => $aktif ? null : route('pengiriman.pin'),
        ])->header('Cache-Control', 'no-store');
    }

    /**
     * Cocokkan PIN kurir, lalu lanjutkan ke halaman yang tadi dituju.
     */
    public function pinVerify(Request $request)
    {
        $pin = (string) $request->input('pin', '');

        // Tujuan bisa ikut di form (hidden "next") supaya tetap terbawa walau
        // session sempat hilang sebelum PIN diketik.
        $next = ExpiredCsrfResponder::sanitizeUrl($request, $request->input('next'));

        if ($next) {
            KurirPinGate::setIntended($request, $next);
        }

        $kembali = fn (string $pesan) => redirect()
            ->route('pengiriman.pin', $next ? ['next' => $next] : [])
            ->withErrors(['pin' => $pesan]);

        $formatBenar = (bool) preg_match('/^\d{6}$/', $pin);

        // Ada surat jalan yang dituju: PIN harus PIN proyek surat jalan itu.
        $kunci = KurirPinGate::kunciDariUrl($next ?: KurirPinGate::peekIntended($request));
        if ($kunci !== null) {
            if (KurirPinGate::pinUntukKunci($kunci) === null) {
                return $kembali('PIN kurir untuk proyek surat jalan ini belum diatur. Hubungi admin.');
            }
            if (! $formatBenar || ! KurirPinGate::matches($pin, $kunci)) {
                return $kembali($formatBenar && KurirPinGate::kunciUntukPin($pin) !== null
                    ? 'PIN ini untuk proyek lain. Masukkan PIN kurir proyek surat jalan ini.'
                    : 'PIN salah. Silakan coba lagi.');
            }
        } else {
            // Tanpa tujuan: PIN menentukan proyeknya sendiri (PIN proyek unik antar proyek).
            if (! KurirPinGate::adaPin()) {
                return $kembali('PIN kurir belum diatur pada server. Hubungi admin.');
            }
            $kunci = $formatBenar ? KurirPinGate::kunciUntukPin($pin) : null;
            if ($kunci === null) {
                return $kembali('PIN salah. Silakan coba lagi.');
            }
        }

        // regenerate() di dalam remember() mengganti id session, jadi alamat
        // tujuan diambil dulu sebelum penanda lolos PIN disimpan.
        $intended = KurirPinGate::pullIntended($request);
        KurirPinGate::remember($request, $kunci);

        return $this->afterPin($request, $intended);
    }

    /**
     * Ke mana kurir diarahkan setelah gerbang PIN terlewati.
     */
    private function afterPin(Request $request, ?string $intended = null)
    {
        $intended = $intended ?? KurirPinGate::pullIntended($request);

        if ($intended) {
            return redirect($intended);
        }

        // Daftar pengiriman hanya untuk user internal; kurir tanpa akun akan
        // terlempar ke halaman login kalau diarahkan ke sana.
        if ($request->user()) {
            return redirect()->route('pengiriman.index');
        }

        // Tujuan hilang (misalnya session sempat mati). Surat jalan terakhir
        // yang dibuka di browser ini masih diingat lewat cookie, jadi kurir
        // langsung dikembalikan ke sana tanpa mengetik apa pun, asal PIN yang
        // tadi dimasukkan bukan PIN proyek lain (surat jalan yang sudah tidak ada
        // tetap diarahkan seperti dulu; halamannya sendiri yang menjawab).
        $terakhir = KurirPinGate::lastShipmentId($request);
        if ($terakhir) {
            $kunci = KurirPinGate::kunciSuratJalan($terakhir);
            if ($kunci === null || KurirPinGate::passed($request, $kunci)) {
                return redirect()->route('pengiriman.edit', $terakhir);
            }
        }

        // Benar-benar tidak ada petunjuk: tampilkan daftar surat jalan yang
        // belum diantar, tinggal ditekan salah satu.
        return redirect()->route('pengiriman.lanjut');
    }

    /**
     * Daftar surat jalan yang belum diantar, dipakai kalau tujuan kurir benar
     * benar tidak diketahui. Cukup ditekan salah satu, tidak ada yang diketik.
     */
    public function lanjut(Request $request)
    {
        $query = SuratJalanCustomer::query();

        // Kurir tanpa login tidak punya proyek: daftar hanya berisi proyek yang PIN-nya sudah
        // dimasukkan di browser ini. Bila browser ini pernah membuka surat jalan (dan PIN
        // proyeknya sudah benar), daftar dibatasi lagi ke proyek surat jalan itu.
        if (! $request->user()) {
            $this->saringProyekKurir($request, $query);

            $terakhir = KurirPinGate::lastShipmentId($request);
            if ($terakhir && KurirPinGate::passed($request, KurirPinGate::kunciSuratJalan($terakhir) ?? '-')) {
                $proyekId = DB::table('surat_jalan_customers')->where('id', $terakhir)->value('proyek_id');
                if ($proyekId) {
                    ProyekAktif::tetapkanUntukRequest($request, (int) $proyekId);
                }
            }
        }

        $daftar = $query
            ->with('proyek:id,kode,nama_perusahaan')
            ->where(function ($q) {
                $q->whereNull('is_terima')->orWhere('is_terima', 0);
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return view('pengiriman.lanjut', [
            'daftar' => $daftar,
            // Masih tercampur beberapa proyek: tiap baris diberi nama proyeknya.
            'tampilkanProyek' => $daftar->pluck('proyek_id')->filter()->unique()->count() > 1,
        ]);
    }

    /**
     * Batasi query surat jalan ke proyek yang PIN-nya sudah dimasukkan di browser ini:
     * proyek dengan PIN sendiri lewat PIN-nya, proyek tanpa PIN sendiri lewat PIN umum.
     */
    private function saringProyekKurir(Request $request, $query): void
    {
        $lolos = KurirPinGate::kunciLolos($request);
        $umum = in_array(KurirPinGate::UMUM, $lolos, true);
        $proyekIds = collect($lolos)
            ->filter(fn (string $kunci) => str_starts_with($kunci, 'proyek:'))
            ->map(fn (string $kunci) => (int) substr($kunci, 7))
            ->merge($umum ? Proyek::query()->whereNull('pin_kurir')->pluck('id') : [])
            ->unique()->values()->all();

        $query->where(function ($q) use ($proyekIds, $umum) {
            $q->whereIn('surat_jalan_customers.proyek_id', $proyekIds ?: [0]);
            if ($umum) {
                $q->orWhereNull('surat_jalan_customers.proyek_id');
            }
        });
    }

    /**
     * Halaman hasil pengiriman yang sudah diterima. Terbuka tanpa PIN.
     */
    public function show(string $id)
    {
        $shipment = SuratJalanCustomer::findOrFail($id);

        // Belum diterima berarti masih perlu diisi kurir; kembalikan ke form.
        if (! $shipment->is_terima) {
            return redirect()->route('pengiriman.edit', $shipment->id);
        }

        return view('pengiriman.show', [
            'shipment' => $shipment,
        ]);
    }

    /**
     * Kirim satu foto bukti sebagai unduhan, dengan nama file aslinya.
     *
     * Dilayani lewat controller (bukan tautan langsung ke /storage) supaya
     * header Content-Disposition-nya benar di browser HP, dan supaya foto
     * hanya bisa diambil lewat surat jalan pemiliknya.
     */
    public function downloadFoto(string $id, string $media)
    {
        $shipment = SuratJalanCustomer::findOrFail($id);

        $foto = $shipment->images()->whereKey($media)->firstOrFail();

        $disk = Storage::disk($foto->disk ?: 'public');

        if (! $disk->exists($foto->path)) {
            abort(404, 'Berkas foto tidak ditemukan.');
        }

        $nama = $foto->original_name ?: basename($foto->path);

        return $disk->download($foto->path, $nama);
    }

    public function edit(string $id)
    {
        $shipment = SuratJalanCustomer::findOrFail($id);

        // Diingat supaya gerbang PIN bisa mengembalikan kurir ke sini nanti.
        KurirPinGate::rememberShipment($shipment->id);

        // Sudah diterima: tidak ada yang perlu diisi lagi, tampilkan hasilnya.
        if ($shipment->is_terima) {
            return redirect()->route('pengiriman.show', $shipment->id);
        }

        // Surat jalan ini dicetak gabungan dan dikirim bersama induknya. QR
        // lamanya diarahkan ke form induk supaya semuanya selesai sekaligus.
        if ($shipment->gabung_ke_id) {
            $induk = SuratJalanCustomer::find($shipment->gabung_ke_id);
            if ($induk && ! $induk->is_terima && ! $induk->gabung_ke_id) {
                return redirect()->route('pengiriman.edit', $induk->id);
            }
        }

        if ($shipment->is_verifikasi != 1) {
            return response()->view('pengiriman.notice', [
                'title' => 'Belum Diverifikasi',
                'message' => 'Surat jalan ' . ($shipment->nomor_surat_jalan ?: $shipment->id)
                    . ' belum diverifikasi, jadi form pengiriman belum bisa diisi. '
                    . 'Silakan hubungi admin gudang terlebih dahulu.',
            ], 422);
        }

        $anggotaBelumVerifikasi = $this->gabungan->anggotaBelumVerifikasi($shipment);
        if ($anggotaBelumVerifikasi->isNotEmpty()) {
            return response()->view('pengiriman.notice', [
                'title' => 'Belum Diverifikasi',
                'message' => 'Surat jalan ' . ($shipment->nomor_surat_jalan ?: $shipment->id)
                    . ' dicetak gabungan dengan '
                    . $anggotaBelumVerifikasi->pluck('nomor_surat_jalan')->implode(', ')
                    . ' yang belum diverifikasi, jadi form pengiriman belum bisa diisi. '
                    . 'Silakan hubungi admin gudang terlebih dahulu.',
            ], 422);
        }

        return view('pengiriman.edit', [
            'shipment' => $shipment,
            'anggotaGabungan' => $this->gabungan->anggota($shipment)
                ->reject(fn (SuratJalanCustomer $sj) => $sj->is_terima)
                ->values(),
        ]);
    }

    public function update(Request $request, string $id)
    {
        try {
            DB::beginTransaction();

            $validated = $request->validate([
                'nama_penerima' => 'required|string|max:255',
                // Kolom nama_jabatan_penerima muat 100 karakter. Batas lama 20
                // menolak jabatan seperti "Wakil Kepala Sekolah Bidang Kurikulum".
                'jabatan_penerima' => 'required|string|max:100',
                'nomor_hp_penerima' => 'required|string|max:20',
                'nama_kepala' => 'required|string|max:255',
                'nomor_hp_kepala' => 'required|string|max:20',

                'latitude' => 'required',
                'longitude' => 'required',





                // Dukung kedua nama field: images[] dan photos[].
                // Rule "image" sengaja tidak dipakai karena daftarnya di Laravel
                // tidak memuat HEIC, jadi foto asli iPhone ikut tertolak.
                'images.*' => 'nullable|mimes:jpeg,jpg,png,webp,heic,heif|max:20480',
                'photos.*' => 'nullable|mimes:jpeg,jpg,png,webp,heic,heif|max:20480',
            ], self::PESAN_VALIDASI, self::NAMA_KOLOM);

            // Foto bukti wajib dua: wajah penerima bersama barang, dan barang
            // bersama tulisan sekolah. Dijaga di sini juga, bukan cuma di layar.
            // Arr::wrap dipakai supaya kiriman satu file (bukan array) ikut
            // tertangani, bukan malah dicor jadi properti objek.
            $files = array_values(array_filter(
                array_merge(
                    Arr::wrap($request->file('images', [])),
                    Arr::wrap($request->file('photos', []))
                ),
                fn ($file) => $file instanceof UploadedFile && $file->isValid()
            ));

            if (count($files) < self::MIN_FOTO_BUKTI) {
                DB::rollBack();

                return response()->json([
                    'ok' => false,
                    'message' => 'Wajib mengunggah ' . self::MIN_FOTO_BUKTI . ' foto bukti pengiriman.',
                    'errors' => [
                        'photos' => [
                            'Foto bukti kurang: ' . count($files) . ' dari ' . self::MIN_FOTO_BUKTI . '. '
                                . 'Lengkapi foto wajah penerima dengan barang, dan foto barang dengan tulisan sekolah.',
                        ],
                    ],
                ], 422);
            }

            // Dikunci supaya dua kiriman bersamaan (tombol ditekan dua kali) tidak
            // sama-sama lolos dan menggandakan foto.
            $shipment = SuratJalanCustomer::query()->lockForUpdate()->findOrFail($id);

            // Sudah diterima lewat kiriman sebelumnya: jangan ditimpa, cukup arahkan ke hasilnya.
            if ($shipment->is_terima) {
                DB::rollBack();

                return response()->json([
                    'ok' => true,
                    'message' => 'Pengiriman sudah dikonfirmasi sebelumnya',
                    'redirect' => route('pengiriman.show', $shipment->id),
                ]);
            }

            // Longgar (!=) karena kolom is_verifikasi tidak di-cast, jadi driver DB
            // bisa mengembalikannya sebagai string "1".
            if ($shipment->is_verifikasi != 1) {
                DB::rollBack();
                return response()->json(['ok' => false, 'message' => 'Dokumen belum diverifikasi'], 422);
            }

            // Surat jalan yang dicetak gabungan ikut diterima, jadi semuanya harus sudah diverifikasi.
            $anggotaBelumVerifikasi = $this->gabungan->anggotaBelumVerifikasi($shipment);
            if ($anggotaBelumVerifikasi->isNotEmpty()) {
                DB::rollBack();
                return response()->json([
                    'ok' => false,
                    'message' => 'Surat jalan gabungan belum diverifikasi: '
                        . $anggotaBelumVerifikasi->pluck('nomor_surat_jalan')->implode(', ')
                        . '. Hubungi admin gudang terlebih dahulu.',
                ], 422);
            }

            $dataPenerimaan = [
                'nama_penerima' => $validated['nama_penerima'],
                'nama_jabatan_penerima' => $validated['jabatan_penerima'],
                'nomor_hp_penerima' => $validated['nomor_hp_penerima'],
                'nama_kepala_sekolah' => $validated['nama_kepala'],
                'nomor_hp_kepala_sekolah' => $validated['nomor_hp_kepala'],
                'is_terima' => 1, // atau status lain sesuai kebutuhan


                'latitude' => $validated['latitude'] ?? null,

                'longitude' => $validated['longitude'] ?? null,


                'tanggal_terkirim' => now(),
            ];

            // Update data pengiriman
            $shipment->update($dataPenerimaan);

            // Simpan foto lewat relasi media (collection: pengiriman). Daftarnya
            // sudah digabung dan disaring saat pengecekan jumlah di atas.
            $mediaBaru = [];
            if (!empty($files)) {
                foreach ($files as $file) {
                    $path = $file->store('media/pengiriman', 'public');
                    $mediaBaru[] = $shipment->media()->create([
                        'collection'    => 'pengiriman',
                        'disk'          => 'public',
                        'path'          => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type'     => $file->getClientMimeType(),
                        'size'          => $file->getSize(),
                    ]);
                }
            }

            // Surat jalan yang dicetak gabungan dengan surat jalan ini ikut diterima
            // dengan data penerima dan foto yang sama.
            $this->gabungan->selesaikanAnggota($shipment, $dataPenerimaan, $mediaBaru);

            DB::commit();

            return response()->json([
                'ok' => true,
                'message' => 'Pengiriman berhasil dikonfirmasi',
                'redirect' => route('pengiriman.show', $shipment->id)
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'ok' => false,
                'message' => 'Data tidak valid',
                'errors' => $e->errors()
            ], 422);
        } catch (\Throwable $e) {
            DB::rollBack();

            // Kode rujukan yang sama tampil di layar kurir, jadi screenshot error
            // bisa dicocokkan dengan catatan lengkapnya di storage/logs/laravel.log.
            $ref = strtoupper(Str::random(6));
            Log::error('Gagal konfirmasi pengiriman', [
                'ref' => $ref,
                'surat_jalan_id' => $id,
                'exception' => $e,
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'Gagal konfirmasi: ' . ($e->getMessage() ?: class_basename($e)),
                'ref' => $ref,
            ], 500);
        }
    }






    // Tambahkan route di web.php atau routes file Anda:
    // Route::post('/pengiriman/mark-done/{id}', [YourController::class, 'markDone'])->name('pengiriman.mark-done');

    public function markDone(Request $request, $id)
    {
        try {
            $sj = SuratJalanCustomer::findOrFail($id);

            // Validasi apakah kurir ini yang bertugas
            $user = $request->user();
            if ($user && $user->name) {
                $kurirId = Kurir::where('nama_kurir', $user->name)->value('id');
                if ($kurirId && $sj->kurir_id != $kurirId) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses untuk menyelesaikan pengiriman ini.'
                    ], 403);
                }
            }

            // Update status
            $sj->is_terima = true;
            $sj->tanggal_terima = now();
            $sj->save();

            return response()->json([
                'success' => true,
                'message' => 'Pengiriman berhasil ditandai selesai.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses: ' . $e->getMessage()
            ], 500);
        }
    }
}
