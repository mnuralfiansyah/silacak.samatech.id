<?php

namespace App\Http\Controllers\Master;



use App\Models\BarangVarian;

use App\Models\Gudang;

use App\Models\StokBarang;

use Illuminate\Support\Facades\Auth;

use Illuminate\Support\Facades\Schema;

use Illuminate\Support\Carbon;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\KategoriBarang;
use App\Models\SatuanBarang;
use App\Models\BarangSpesifikasi;
use App\Models\Media;
use App\Models\EkstraOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Exports\BarangTemplateExport;
use App\Exports\GenericModelExport;
use App\Imports\BarangsImport;
use App\Support\BarangColumns;
use App\Support\BarangLabel;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class BarangController extends Controller
{


    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
        $this->middleware('permission:view.barangs')->only(['index', 'show']);
        $this->middleware('permission:create.barangs')->only(['create', 'store', 'importSubmit']);
        $this->middleware('permission:edit.barangs')->only(['edit', 'update']);
        $this->middleware('permission:delete.barangs')->only(['destroy', 'forceDelete', 'restore']);
    }


    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $request->validate(['kategori_barang_id' => ['nullable', 'integer', 'min:1']]);
        $perPage = $request->get('per_page', 10);

        $query = $this->applyPenyediaScope(Barang::query(), $request->user())
            ->withSum('stokBarangs as stok_ready', 'qty');

        // Search
        if ($request->has('search') && $request->search != '') {
            $query->search($request->search);
        }

        // Filter by satuan
        if ($request->has('satuan') && $request->satuan != '') {
            $query->bySatuan($request->satuan);
        }

        if ($request->filled('kategori_barang_id')) {
            $query->where('kategori_barang_id', $request->integer('kategori_barang_id'));
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $barangs = $query->paginate($perPage);

        $satuan = SatuanBarang::pilihan();
        // Kategori ikut tersaring ke proyek aktif lewat BelongsToProyek.
        $kategoriBarangs = $this->applyPenyediaScope(KategoriBarang::query(), $request->user())
            ->orderBy('nama_kategori_barang')->orderBy('id')->get(['id', 'nama_kategori_barang']);

        return view('master.barang.index', compact('barangs', 'satuan', 'kategoriBarangs'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $satuan = SatuanBarang::pilihan();
        $kategoriBarangs = $this->pilihanKategori();
        return view('master.barang.create', compact('satuan', 'kategoriBarangs'));
    }

    /** Kategori barang yang boleh dipilih: proyek aktif (global scope) dan penyedia user, sama seperti filter di daftar barang. */
    private function kategoriTerlihat()
    {
        return $this->applyPenyediaScope(KategoriBarang::query(), Auth::user());
    }

    private function pilihanKategori()
    {
        return $this->kategoriTerlihat()->orderBy('nama_kategori_barang')->get(['id', 'nama_kategori_barang']);
    }

    /** Kategori dan gender barang: opsional; kategori harus milik proyek yang sedang dibuka. */
    private function aturanKategoriGender(): array
    {
        return [
            'kategori_barang_id' => ['nullable', 'integer', function ($attribute, $value, $fail) {
                if (! $this->kategoriTerlihat()->whereKey($value)->exists()) {
                    $fail('Kategori barang tidak ditemukan di proyek ini.');
                }
            }],
            // pria/wanita; nilai lama lain (bila ada) tetap boleh disimpan apa adanya.
            'gender' => ['nullable', 'string', 'max:20'],
        ];
    }

    private function isiKategoriGender(Barang $barang, Request $request): void
    {
        $barang->kategori_barang_id = $request->filled('kategori_barang_id') ? (int) $request->input('kategori_barang_id') : null;
        $barang->gender = $request->filled('gender') ? $request->input('gender') : null;
    }

    /**
     * Store a newly created resource in storage.
     */


    public function store(Request $request)
    {

        // return $request;
        // --- Normalisasi awal: empty string => null, trim, uppercase untuk barcode/kode ---
        $barcodeBarang = $request->barcode_barang;
        $kodeBarang    = $request->kode_barang;

        $barcodeBarang = ($barcodeBarang === '' || $barcodeBarang === null) ? null : strtoupper(trim($barcodeBarang));
        $kodeBarang    = ($kodeBarang === '' || $kodeBarang === null) ? null : strtoupper(trim($kodeBarang));

        // Normalisasi varians jika ada
        $varians = $request->input('varians', []);
        $normalizedVarians = [];
        if (is_array($varians)) {
            foreach ($varians as $v) {
                $normalizedVarians[] = [
                    'barcode_varian' => isset($v['barcode_varian']) && $v['barcode_varian'] !== ''
                        ? strtoupper(trim($v['barcode_varian']))
                        : null,
                    'nama_varian'    => isset($v['nama_varian']) ? trim($v['nama_varian']) : null,
                ];
            }
        }

        // Merge kembali ke request agar tervalidasi sesuai nilai normalisasi
        $barcodeBarang = $kodeBarang;
        $request->merge([
            'barcode_barang' => $kodeBarang,
            'kode_barang'    => $kodeBarang,
            'varians'        => $normalizedVarians,
        ]);

        // Normalisasi harga (hanya digit) untuk melewati validasi dengan aman
        if ($request->user() && $request->user()->can('harga.barangs')) {
            $hargaRaw = $request->input('harga');
            if ($hargaRaw !== null && $hargaRaw !== '') {
                $request->merge(['harga' => preg_replace('/[^0-9]/', '', (string)$hargaRaw)]);
            }
        }

        // --- Rules dasar ---
        $rules = [
            'barcode_barang' => ['nullable', 'string', 'max:255'],
            'kode_barang'    => ['nullable', 'string', 'max:255'],
            'nama_barang'    => ['required', 'string', 'max:255'],
            'deskripsi'      => ['nullable', 'string'],
            'satuan'         => ['nullable', 'string', 'max:255', SatuanBarang::aturan()],
            ...$this->aturanKategoriGender(),
            'has_varian'     => ['nullable', 'boolean'],
            // Spesifikasi + Foto
            'spesifikasi'                => ['nullable', 'array'],
            'spesifikasi.*.detail'       => ['nullable', 'string', 'max:2000'],
            'spesifikasi.*.photos'       => ['nullable', 'array'],
            'spesifikasi.*.photos.*'     => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];

        // penyedia_id ditentukan oleh controller dari user login (tanpa input form)

        // Validasi harga hanya jika user memiliki permission "harga.barangs"
        if ($request->user() && $request->user()->can('harga.barangs')) {
            $rules['harga'] = ['nullable', 'integer', 'min:0'];
        }

        // Rules varian jika has_varian
        $hasVarian = (bool)$request->boolean('has_varian');
        if ($hasVarian) {
            $rules['varians'] = ['required', 'array', 'min:1'];
            $rules['varians.*.nama_varian'] = ['required', 'string', 'max:255'];
            $rules['varians.*.barcode_varian'] = ['nullable', 'string', 'max:255'];
        } else {
            // bila tidak punya varian, izinkan varians kosong
            $rules['varians'] = ['nullable', 'array'];
        }

        $messages = [
            'nama_barang.required'        => 'Nama barang wajib diisi',
            'varians.required'            => 'Tambahkan minimal 1 varian.',
            'varians.min'                 => 'Tambahkan minimal 1 varian.',
            'varians.*.nama_varian.*'     => 'Nama varian wajib diisi dan maksimal 255 karakter.',
            'varians.*.barcode_varian.*'  => 'Barcode varian maksimal 255 karakter.',
            // Spesifikasi messages
            'spesifikasi.array'                   => 'Format spesifikasi tidak valid.',
            'spesifikasi.*.detail.max'            => 'Detail spesifikasi maksimal 2000 karakter.',
            'spesifikasi.*.photos.array'          => 'Format foto spesifikasi tidak valid.',
            'spesifikasi.*.photos.*.image'        => 'File harus berupa gambar.',
            'spesifikasi.*.photos.*.mimes'        => 'Format gambar harus JPG, JPEG, atau PNG.',
            'spesifikasi.*.photos.*.max'          => 'Ukuran gambar maksimal 2MB per file.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        // Validasi kustom: non-duplikat (in-memory & ke DB) + cross-table
        $validator->after(function ($validator) use ($barcodeBarang, $normalizedVarians) {
            // Kumpulkan semua barcode varian yang terisi
            $variantBarcodes = [];
            foreach ($normalizedVarians as $idx => $v) {
                $bc = $v['barcode_varian'] ?? null;
                if ($bc !== null && $bc !== '') {
                    $variantBarcodes[] = $bc;
                }
            }

            // 1) In-memory: duplikat antar varian
            if (count($variantBarcodes) !== count(array_unique($variantBarcodes))) {
                $validator->errors()->add('varians', 'Terdapat barcode varian yang duplikat pada form.');
            }

            // 2) In-memory: barcode barang tidak boleh sama dengan salah satu barcode varian
            if ($barcodeBarang !== null && $barcodeBarang !== '' && in_array($barcodeBarang, $variantBarcodes, true)) {
                $validator->errors()->add('barcode_barang', 'Barcode barang tidak boleh sama dengan barcode varian.');
            }

            // 3) Cek ke DB untuk barcode_barang:
            if ($barcodeBarang !== null && $barcodeBarang !== '') {
                // a) Tidak boleh sama dengan barcode barang lain (yang belum terhapus)
                $existsBarang = Barang::withTrashed()
                    ->where('barcode_barang', $barcodeBarang)
                    ->whereNull('deleted_at')
                    ->exists();
                if ($existsBarang) {
                    $validator->errors()->add('barcode_barang', 'Barcode barang sudah digunakan.');
                }

                // b) Tidak boleh sama dengan barcode varian manapun (cross-table)
                $existsAsVarian = BarangVarian::withTrashed()
                    ->where('barcode_varian', $barcodeBarang)
                    ->whereNull('deleted_at')
                    ->exists();
                if ($existsAsVarian) {
                    $validator->errors()->add('barcode_barang', 'Barcode barang bentrok dengan barcode varian yang sudah ada.');
                }
            }

            // 4) Cek ke DB untuk masing-masing barcode_varian:
            if (!empty($variantBarcodes)) {
                // a) Tidak boleh sama dengan barcode varian lain di DB
                $dupsVarianDB = BarangVarian::withTrashed()
                    ->whereIn('barcode_varian', $variantBarcodes)
                    ->whereNull('deleted_at')
                    ->pluck('barcode_varian')
                    ->toArray();
                if (!empty($dupsVarianDB)) {
                    $validator->errors()->add('varians', 'Ada barcode varian yang sudah digunakan: ' . implode(', ', array_unique($dupsVarianDB)));
                }

                // b) Tidak boleh sama dengan barcode barang manapun di DB
                $dupsVsBarang = Barang::withTrashed()
                    ->whereIn('barcode_barang', $variantBarcodes)
                    ->whereNull('deleted_at')
                    ->pluck('barcode_barang')
                    ->toArray();
                if (!empty($dupsVsBarang)) {
                    $validator->errors()->add('varians', 'Ada barcode varian yang bentrok dengan barcode barang: ' . implode(', ', array_unique($dupsVsBarang)));
                }
            }
        });

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal menambahkan barang. Periksa kembali data yang diinputkan.');
        }

        try {
            DB::beginTransaction();

            // Buat barang
            $barang = new Barang();
            $barang->barcode_barang = $barcodeBarang;
            $barang->kode_barang    = $kodeBarang;
            $barang->nama_barang    = $request->string('nama_barang');
            $barang->deskripsi      = $request->input('deskripsi');
            $barang->satuan         = $request->input('satuan');
            $this->isiKategoriGender($barang, $request);
            // Set harga hanya jika user memiliki permission harga.barangs
            if ($request->user() && $request->user()->can('harga.barangs')) {
                $hargaInput = $request->input('harga');
                if ($hargaInput !== null && $hargaInput !== '') {
                    // Normalisasi input harga: ambil hanya digit (tanpa pemisah ribuan)
                    $digitsOnly = preg_replace('/[^0-9]/', '', (string)$hargaInput);
                    $barang->harga = ($digitsOnly === '') ? null : (int)$digitsOnly;
                } else {
                    $barang->harga = null;
                }
            }

            // Set penyedia_id: pakai penyedia user jika ada, jika tidak pakai input admin
            $barang->penyedia_id = $request->user()?->penyedia_id ?: ($request->input('penyedia_id') ?: null);

            // optional: audit (jika kamu ingin simpan created_by)
            if (Schema::hasColumn('barangs', 'created_by')) {
                $barang->created_by = Auth::id();
            }

            $barang->save();

            // Buat varians jika diminta
            if ($hasVarian && is_array($normalizedVarians) && count($normalizedVarians)) {
                foreach ($normalizedVarians as $v) {
                    // Lewati baris kosong (nama_varian wajib via validator, tapi berjaga-jaga)
                    if (!isset($v['nama_varian']) || trim($v['nama_varian']) === '') {
                        continue;
                    }

                    $var = new BarangVarian();
                    $var->barang_id      = $barang->id;
                    $var->nama_varian    = $v['nama_varian'];
                    $var->barcode_varian = $v['barcode_varian'] ?: null;

                    if (Schema::hasColumn('barang_varians', 'created_by')) {
                        $var->created_by = Auth::id();
                    }

                    $var->save();
                }
            }

            // Simpan Spesifikasi & Foto (jika ada)
            $specs = $request->input('spesifikasi', []);
            if (is_array($specs) && count($specs)) {
                foreach ($specs as $idx => $spec) {
                    $detail = isset($spec['detail']) ? trim((string) $spec['detail']) : null;
                    $hasPhotos = $request->hasFile("spesifikasi.$idx.photos");

                    // Skip jika tidak ada detail dan tidak ada foto sama sekali
                    if (($detail === null || $detail === '') && !$hasPhotos) {
                        continue;
                    }

                    $barangSpec = new BarangSpesifikasi();
                    $barangSpec->barang_id = $barang->id;
                    $barangSpec->detail = $detail;
                    $barangSpec->save();

                    if ($hasPhotos) {
                        $files = $request->file("spesifikasi.$idx.photos", []);
                        foreach ($files as $file) {
                            if (!$file) { continue; }
                            $path = $file->store("barang_spesifikasi/{$barang->id}/{$barangSpec->id}", 'public');

                            $media = new Media();
                            $media->mediable_id = $barangSpec->id;
                            $media->mediable_type = \App\Models\BarangSpesifikasi::class;
                            $media->collection = 'spesifikasi_photos';
                            $media->disk = 'public';
                            $media->path = $path;
                            $media->original_name = $file->getClientOriginalName();
                            $media->mime_type = $file->getClientMimeType();
                            $media->size = $file->getSize();
                            $media->save();
                        }
                    }
                }
            }

            DB::commit();

            return redirect()->route('barangs.index')
                ->with('success', 'Barang "' . $barang->nama_barang . '" berhasil ditambahkan');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal menambahkan barang: ' . $e->getMessage());
        }
    }


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $barang = $this->applyPenyediaScope(
                Barang::with(['varians', 'creator', 'updater', 'deleter', 'spesifikasis.media']),
                Auth::user()
            )->findOrFail($id);

            // Hitung QTY PO (total dari EkstraOrder: qty_order + qty_ekstra pada parent saja)
            $qtyPoTotal = (int) EkstraOrder::whereNull('parent_id')
                ->where('barang_id', $barang->id)
                ->selectRaw('COALESCE(SUM(qty_order + qty_ekstra),0) as t')
                ->value('t');

            // Return view untuk web interface
            return view('master.barang.show', compact('barang', 'qtyPoTotal'));
        } catch (\Exception $e) {
            return redirect()->route('barangs.index')
                ->with('error', 'Barang tidak ditemukan');
        }
    }

    /**
     * Display stock card for the specified barang.
     */
    public function kartuStok(Request $request, Barang $barang)
    {
        // Akses: jika user dibatasi penyedia, pastikan barang milik penyedia yang sama
        $user = $request->user();
        if ($this->restrictsByPenyedia($user) && (int)$barang->penyedia_id !== (int)$user->penyedia_id) {
            return redirect()->route('barangs.index')->with('error', 'Barang tidak ditemukan');
        }
        // return "a";
        $query = StokBarang::with([
            'gudang:id,nama_gudang',
            'varianBarang:id,barang_id,nama_varian',
            'creator:id,name',
        ])->where('barang_id', $barang->id);

        if ($request->filled('gudang_id')) {
            $query->where('gudang_id', (int) $request->gudang_id);
        }

        if ($request->filled('varian_id')) {
            $query->where('barang_varian_id', (int) $request->varian_id);
        }

        if ($request->filled('start_date')) {
            try {
                $startDate = Carbon::parse($request->start_date)->startOfDay();
                $query->where('created_at', '>=', $startDate);
            } catch (\Exception $e) {
                // Abaikan tanggal yang tidak valid
            }
        }

        if ($request->filled('end_date')) {
            try {
                $endDate = Carbon::parse($request->end_date)->endOfDay();
                $query->where('created_at', '<=', $endDate);
            } catch (\Exception $e) {
                // Abaikan tanggal yang tidak valid
            }
        }

        $stokEntries = $query
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $totalIn = $stokEntries->filter(fn ($entry) => $entry->qty > 0)->sum('qty');
        $totalOut = $stokEntries->filter(fn ($entry) => $entry->qty < 0)->sum('qty');

        $running = 0;
        $stokEntries = $stokEntries->map(function ($entry) use (&$running) {
            $running += (int) $entry->qty;
            $entry->setAttribute('saldo', $running);
            $entry->setAttribute('ref_label', $entry->ref_model ? class_basename($entry->ref_model) : null);
            return $entry;
        });

        $summary = [
            'total_in'  => $totalIn,
            'total_out' => abs($totalOut),
            'balance'   => $running,
        ];

        $gudangs = Gudang::orderBy('nama_gudang')->get(['id', 'nama_gudang']);
        $varians = $barang->varians()->orderBy('nama_varian')->get(['id', 'nama_varian']);

        $filters = $request->only(['gudang_id', 'varian_id', 'start_date', 'end_date']);

        return view('master.barang.kartu_stok', [
            'barang'       => $barang,
            'stokEntries'  => $stokEntries,
            'summary'      => $summary,
            'gudangs'      => $gudangs,
            'varians'      => $varians,
            'filters'      => $filters,
        ]);
    }


    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        try {
            $barang = $this->applyPenyediaScope(
                Barang::with(['creator', 'updater', 'varians', 'spesifikasis.media']),
                Auth::user()
            )->findOrFail($id);
            $satuan = SatuanBarang::pilihan();
            // DISTINCT pada MySQL dapat menyatukan PASANG/pasang. Nilai persis
            // milik barang ini tetap harus tersedia agar select tidak kosong.
            if (filled($barang->satuan)) {
                $satuan = $satuan->push($barang->satuan)->unique()->values();
            }

            $kategoriBarangs = $this->pilihanKategori();

            return view('master.barang.edit', compact('barang', 'satuan', 'kategoriBarangs'));
        } catch (\Exception $e) {
            return redirect()->route('barangs.index')
                ->with('error', 'Barang tidak ditemukan');
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        // --- Normalisasi awal (empty string -> null, trim, uppercase untuk barcode/kode) ---
        // $barcodeBarang = $request->barcode_barang;
        $barcodeBarang = $request->barcode_barang;
        $kodeBarang    = $request->kode_barang;

        $barcodeBarang = ($barcodeBarang === '' || $barcodeBarang === null) ? null : strtoupper(trim($barcodeBarang));
        $kodeBarang    = ($kodeBarang === '' || $kodeBarang === null) ? null : strtoupper(trim($kodeBarang));

        // Normalisasi varians jika ada
        $variansIn = $request->input('varians', []);
        $normalizedVarians = [];
        if (is_array($variansIn)) {
            foreach ($variansIn as $v) {
                $normalizedVarians[] = [
                    'id'             => isset($v['id']) ? (int)$v['id'] : null,
                    'barcode_varian' => isset($v['barcode_varian']) && $v['barcode_varian'] !== ''
                        ? strtoupper(trim($v['barcode_varian']))
                        : null,
                    'nama_varian'    => isset($v['nama_varian']) ? trim($v['nama_varian']) : null,
                ];
            }
        }
        $removedVarianIds = collect($request->input('removed_varian_ids', []))
            ->filter(fn($x) => $x !== null && $x !== '')
            ->map(fn($x) => (int)$x)
            ->values()
            ->all();

        // Merge kembali ke request agar tervalidasi
        $request->merge([
            'barcode_barang'     => $kodeBarang,
            'kode_barang'        => $kodeBarang,
            'varians'            => $normalizedVarians,
            'removed_varian_ids' => $removedVarianIds,
        ]);

        // Normalisasi harga (hanya digit) sebelum validasi agar rule integer lolos
        if ($request->user() && $request->user()->can('harga.barangs')) {
            $hargaRaw = $request->input('harga');
            if ($hargaRaw !== null && $hargaRaw !== '') {
                $request->merge(['harga' => preg_replace('/[^0-9]/', '', (string)$hargaRaw)]);
            }
        }

        // --- Rules dasar ---
        $rules = [
            'barcode_barang' => ['nullable', 'string', 'max:255'],
            'kode_barang'    => ['nullable', 'string', 'max:255'],
            'nama_barang'    => ['required', 'string', 'max:255'],
            'deskripsi'      => ['nullable', 'string'],
            'satuan'         => ['nullable', 'string', 'max:255', SatuanBarang::aturan()],
            ...$this->aturanKategoriGender(),
            'has_varian'     => ['nullable', 'boolean'],
            'removed_varian_ids' => ['nullable', 'array'],
            'removed_varian_ids.*' => ['integer'],
            // Spesifikasi (eksisting)
            'spesifikasi'                        => ['nullable', 'array'],
            'spesifikasi.*.detail'               => ['nullable', 'string', 'max:2000'],
            'spesifikasi.*.photos'               => ['nullable', 'array'],
            'spesifikasi.*.photos.*'             => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'spesifikasi.*.delete_media'         => ['nullable', 'array'],
            'spesifikasi.*.delete_media.*'       => ['integer'],
            // Spesifikasi baru
            'spesifikasi_baru'                   => ['nullable', 'array'],
            'spesifikasi_baru.*.detail'          => ['nullable', 'string', 'max:2000'],
            'spesifikasi_baru.*.photos'          => ['nullable', 'array'],
            'spesifikasi_baru.*.photos.*'        => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];

        // penyedia_id tidak diubah melalui form; tetap mengikuti saat dibuat / user login

        // Validasi harga hanya jika user memiliki permission "harga.barangs"
        if ($request->user() && $request->user()->can('harga.barangs')) {
            $rules['harga'] = ['nullable', 'integer', 'min:0'];
        }

        $hasVarian = (bool)$request->boolean('has_varian');
        if ($hasVarian) {
            $rules['varians'] = ['required', 'array', 'min:1'];
            $rules['varians.*.id'] = ['nullable', 'integer'];
            $rules['varians.*.nama_varian'] = ['required', 'string', 'max:255'];
            $rules['varians.*.barcode_varian'] = ['nullable', 'string', 'max:255'];
        } else {
            $rules['varians'] = ['nullable', 'array'];
        }

        $messages = [
            'nama_barang.required'        => 'Nama barang wajib diisi',
            'varians.required'            => 'Tambahkan minimal 1 varian.',
            'varians.min'                 => 'Tambahkan minimal 1 varian.',
            'varians.*.nama_varian.*'     => 'Nama varian wajib diisi dan maksimal 255 karakter.',
            'varians.*.barcode_varian.*'  => 'Barcode varian maksimal 255 karakter.',
            // Spesifikasi
            'spesifikasi.*.detail.max'            => 'Detail spesifikasi maksimal 2000 karakter.',
            'spesifikasi.*.photos.*.image'        => 'File harus berupa gambar.',
            'spesifikasi.*.photos.*.mimes'        => 'Format gambar harus JPG, JPEG, atau PNG.',
            'spesifikasi.*.photos.*.max'          => 'Ukuran gambar maksimal 2MB per file.',
            'spesifikasi.*.delete_media.*.integer'=> 'Data penghapusan foto tidak valid.',
            'spesifikasi_baru.*.detail.max'       => 'Detail spesifikasi baru maksimal 2000 karakter.',
            'spesifikasi_baru.*.photos.*.image'   => 'File harus berupa gambar.',
            'spesifikasi_baru.*.photos.*.mimes'   => 'Format gambar harus JPG, JPEG, atau PNG.',
            'spesifikasi_baru.*.photos.*.max'     => 'Ukuran gambar maksimal 2MB per file.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        // --- Validasi tambahan (duplikasi & cross-table) ---
        $validator->after(function ($validator) use ($id, $barcodeBarang, $normalizedVarians, $removedVarianIds) {
            // Ambil semua barcode varian dari input (yang tidak kosong)
            $variantBarcodes = [];
            foreach ($normalizedVarians as $v) {
                if (!empty($v['barcode_varian'])) {
                    $variantBarcodes[] = $v['barcode_varian'];
                }
            }

            // 1) In-memory: duplikat antar varian
            if (count($variantBarcodes) !== count(array_unique($variantBarcodes))) {
                $validator->errors()->add('varians', 'Terdapat barcode varian yang duplikat pada form.');
            }

            // 2) In-memory: barcode barang tidak boleh sama dengan salah satu barcode varian
            if ($barcodeBarang && in_array($barcodeBarang, $variantBarcodes, true)) {
                $validator->errors()->add('barcode_barang', 'Barcode barang tidak boleh sama dengan barcode varian.');
            }

            // 3) Cek DB untuk barcode_barang (exclude current barang)
            if ($barcodeBarang) {
                // a) Bentrok dengan barcode barang lain
                $existsBarang = Barang::withTrashed()
                    ->where('id', '!=', $id)
                    ->where('barcode_barang', $barcodeBarang)
                    ->whereNull('deleted_at')
                    ->exists();
                if ($existsBarang) {
                    $validator->errors()->add('barcode_barang', 'Barcode barang sudah digunakan.');
                }

                // b) Bentrok dengan barcode varian manapun di DB
                $existsAsVarian = BarangVarian::withTrashed()
                    ->where('barcode_varian', $barcodeBarang)
                    ->whereNull('deleted_at')
                    ->exists();
                if ($existsAsVarian) {
                    $validator->errors()->add('barcode_barang', 'Barcode barang bentrok dengan barcode varian yang sudah ada.');
                }
            }

            // 4) Cek DB untuk barcode varian dari input:
            if (!empty($variantBarcodes)) {
                // Kumpulkan ID varian yang masih dipertahankan (untuk exclude saat cek duplikat DB)
                $keptVarianIds = collect($normalizedVarians)
                    ->map(fn($v) => $v['id'] ?? null)
                    ->filter()
                    ->map(fn($x) => (int)$x)
                    ->values()
                    ->all();

                // a) Bentrok dengan varian lain di DB (exclude varian yang sedang diedit & tidak dihapus)
                $dupsVarianDB = BarangVarian::withTrashed()
                    ->whereIn('barcode_varian', $variantBarcodes)
                    ->whereNull('deleted_at')
                    ->when(!empty($keptVarianIds), fn($q) => $q->whereNotIn('id', $keptVarianIds))
                    ->pluck('barcode_varian')
                    ->toArray();
                if (!empty($dupsVarianDB)) {
                    $validator->errors()->add('varians', 'Ada barcode varian yang sudah digunakan: ' . implode(', ', array_unique($dupsVarianDB)));
                }

                // b) Bentrok dengan barcode barang manapun di DB
                $dupsVsBarang = Barang::withTrashed()
                    ->whereIn('barcode_barang', $variantBarcodes)
                    ->whereNull('deleted_at')
                    ->pluck('barcode_barang')
                    ->toArray();
                if (!empty($dupsVsBarang)) {
                    $validator->errors()->add('varians', 'Ada barcode varian yang bentrok dengan barcode barang: ' . implode(', ', array_unique($dupsVsBarang)));
                }
            }
        });

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Gagal mengupdate barang. Periksa kembali data yang diinputkan.');
        }

        try {
            DB::beginTransaction();

            // Update barang
            $barang = $this->applyPenyediaScope(Barang::with('varians'), $request->user())->findOrFail($id);
            $barang->barcode_barang = $kodeBarang;
            $barang->kode_barang    = $kodeBarang;
            $barang->nama_barang    = $request->string('nama_barang');
            $barang->deskripsi      = $request->input('deskripsi');
            $barang->satuan         = $request->input('satuan');
            $this->isiKategoriGender($barang, $request);
            // Update harga hanya jika user memiliki permission harga.barangs
            if ($request->user() && $request->user()->can('harga.barangs')) {
                $hargaInput = $request->input('harga');
                if ($hargaInput !== null && $hargaInput !== '') {
                    $digitsOnly = preg_replace('/[^0-9]/', '', (string)$hargaInput);
                    $barang->harga = ($digitsOnly === '') ? null : (int)$digitsOnly;
                } else {
                    $barang->harga = null;
                }
            }
            if (Schema::hasColumn('barangs', 'last_updated_by')) {
                $barang->last_updated_by = Auth::id();
            }
            $barang->save();

            // Sync varian
            $hasVarian = (bool)$request->boolean('has_varian');

            if ($hasVarian) {
                // 1) Hapus varian yang ditandai (jika belong ke barang ini)
                if (!empty($removedVarianIds)) {
                    $toDelete = BarangVarian::where('barang_id', $barang->id)
                        ->whereIn('id', $removedVarianIds)
                        ->get();

                    foreach ($toDelete as $del) {
                        // soft delete bila model varian pakai SoftDeletes, else forceDelete
                        method_exists($del, 'delete') ? $del->delete() : $del->forceDelete();
                    }
                }

                // 2) Create / Update varian dari input
                foreach ($normalizedVarians as $v) {
                    // Lewati baris yang tidak punya nama (validator sudah enforce, tapi berjaga-jaga)
                    if (empty($v['nama_varian'])) {
                        continue;
                    }

                    if (!empty($v['id'])) {
                        // UPDATE varian lama (pastikan milik barang ini)
                        $var = $barang->varians->firstWhere('id', (int)$v['id']);
                        if ($var) {
                            $var->nama_varian    = $v['nama_varian'];
                            $var->barcode_varian = $v['barcode_varian'] ?: null;
                            if (Schema::hasColumn('barang_varians', 'last_updated_by')) {
                                $var->last_updated_by = Auth::id();
                            }
                            $var->save();
                        }
                    } else {
                        // CREATE varian baru
                        $new = new BarangVarian();
                        $new->barang_id      = $barang->id;
                        $new->nama_varian    = $v['nama_varian'];
                        $new->barcode_varian = $v['barcode_varian'] ?: null;
                        if (Schema::hasColumn('barang_varians', 'created_by')) {
                            $new->created_by = Auth::id();
                        }
                        $new->save();
                    }
                }
            } else {
                // Jika user mematikan varian, opsional: hapus semua varian barang ini
                // Uncomment jika ingin mengosongkan:
                // foreach ($barang->varians as $var) {
                //     method_exists($var, 'delete') ? $var->delete() : $var->forceDelete();
                // }
            }

            // ---- Sync Spesifikasi + Foto ----
            // Update teks + tambah foto + hapus foto pada spesifikasi eksisting
            $barang->load('spesifikasis.media');
            $specInputs = $request->input('spesifikasi', []);
            if (is_array($specInputs)) {
                foreach ($specInputs as $specId => $specData) {
                    if (!$specId) continue;
                    $spec = $barang->spesifikasis->firstWhere('id', (int)$specId);
                    if (!$spec) continue;

                    // Update detail
                    if (array_key_exists('detail', $specData)) {
                        $spec->detail = $specData['detail'] ?? null;
                        if (Schema::hasColumn('barang_spesifikasis', 'last_updated_by')) {
                            $spec->last_updated_by = Auth::id();
                        }
                        $spec->save();
                    }

                    // Hapus foto yang ditandai
                    $deleteIds = collect($specData['delete_media'] ?? [])->filter()->map(fn($x) => (int)$x)->all();
                    if (!empty($deleteIds)) {
                        $toDel = $spec->media->whereIn('id', $deleteIds);
                        foreach ($toDel as $m) {
                            try { Storage::disk('public')->delete($m->path); } catch (\Throwable $ex) {}
                            $m->delete();
                        }
                    }

                    // Tambah foto baru (jika ada upload)
                    if ($request->hasFile("spesifikasi.$specId.photos")) {
                        $files = $request->file("spesifikasi.$specId.photos", []);
                        foreach ($files as $file) {
                            if (!$file) continue;
                            $path = $file->store("barang_spesifikasi/{$barang->id}/{$spec->id}", 'public');
                            $media = new Media();
                            $media->mediable_id = $spec->id;
                            $media->mediable_type = \App\Models\BarangSpesifikasi::class;
                            $media->collection = 'spesifikasi_photos';
                            $media->disk = 'public';
                            $media->path = $path;
                            $media->original_name = $file->getClientOriginalName();
                            $media->mime_type = $file->getClientMimeType();
                            $media->size = $file->getSize();
                            $media->save();
                        }
                    }
                }
            }

            // Spesifikasi baru
            $newSpecs = $request->input('spesifikasi_baru', []);
            if (is_array($newSpecs)) {
                foreach ($newSpecs as $idx => $specData) {
                    $detail = isset($specData['detail']) ? trim((string)$specData['detail']) : null;
                    $hasPhotos = $request->hasFile("spesifikasi_baru.$idx.photos");
                    if (($detail === null || $detail === '') && !$hasPhotos) continue;

                    $new = new BarangSpesifikasi();
                    $new->barang_id = $barang->id;
                    $new->detail = $detail;
                    if (Schema::hasColumn('barang_spesifikasis', 'created_by')) {
                        $new->created_by = Auth::id();
                    }
                    $new->save();

                    if ($hasPhotos) {
                        $files = $request->file("spesifikasi_baru.$idx.photos", []);
                        foreach ($files as $file) {
                            if (!$file) continue;
                            $path = $file->store("barang_spesifikasi/{$barang->id}/{$new->id}", 'public');
                            $media = new Media();
                            $media->mediable_id = $new->id;
                            $media->mediable_type = \App\Models\BarangSpesifikasi::class;
                            $media->collection = 'spesifikasi_photos';
                            $media->disk = 'public';
                            $media->path = $path;
                            $media->original_name = $file->getClientOriginalName();
                            $media->mime_type = $file->getClientMimeType();
                            $media->size = $file->getSize();
                            $media->save();
                        }
                    }
                }
            }

            DB::commit();

            return redirect()->route('barangs.index')
                ->with('success', 'Barang "' . $barang->nama_barang . '" berhasil diupdate');
        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Gagal mengupdate barang: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id)
    {
        try {
            DB::beginTransaction();

            $barang = $this->applyPenyediaScope(Barang::query(), Auth::user())->findOrFail($id);
            $namaBarang = $barang->nama_barang;
            $barang->delete();

            DB::commit();

            if (!$request->expectsJson() && !$request->ajax()) {
                return redirect()->route('barangs.index')
                    ->with('success', 'Barang "' . $namaBarang . '" berhasil dihapus');
            }

            return response()->json([
                'success' => true,
                'message' => 'Barang "' . $namaBarang . '" berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            if (!$request->expectsJson() && !$request->ajax()) {
                return redirect()->route('barangs.index')
                    ->with('error', 'Gagal menghapus barang: ' . $e->getMessage());
            }

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus barang',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get audit logs for specific barang.
     */
    public function audits(string $id)
    {
        try {
            $barang = $this->applyPenyediaScope(Barang::query(), Auth::user())->findOrFail($id);
            $audits = $barang->audits()->with('user')->orderBy('created_at', 'desc')->get();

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

    /**
     * Restore soft deleted resource.
     */
    public function restore(string $id)
    {
        try {
            DB::beginTransaction();

            $barang = $this->applyPenyediaScope(Barang::withTrashed(), Auth::user())->findOrFail($id);
            $barang->restore();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Barang berhasil dipulihkan',
                'data' => $barang
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal memulihkan barang',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Force delete (permanent delete).
     */
    public function forceDelete(string $id)
    {
        try {
            DB::beginTransaction();

            $barang = $this->applyPenyediaScope(Barang::withTrashed(), Auth::user())->findOrFail($id);
            $barang->forceDelete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Barang berhasil dihapus permanen'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus barang permanen',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export daftar barang ke Excel.
     */
    public function export(Request $request)
    {
        $request->validate(['kategori_barang_id' => ['nullable', 'integer', 'min:1']]);
        $columns = BarangColumns::exportColumns();
        $headings = BarangColumns::exportHeadings();
        // Scope export by penyedia_id if applicable
        $export = new GenericModelExport(
            Barang::class,
            $request,
            $columns,
            $headings,
            'barangs.xlsx',
            null,
            [],
            function () use ($request) {
                $q = $this->applyPenyediaScope(Barang::query(), $request->user());
                if ($request->filled('satuan')) {
                    $q->bySatuan($request->satuan);
                }
                if ($request->filled('kategori_barang_id')) {
                    $q->where('kategori_barang_id', $request->integer('kategori_barang_id'));
                }
                return $q;
            }
        );
        return Excel::download($export, 'barangs.xlsx');
    }

    /**
     * Download template import barang (tanpa kolom penyedia_id karena mengikuti user login).
     */
    public function template(Request $request)
    {
        return (new BarangTemplateExport($request->user()))->download('template_barang.xlsx');
    }

    /**
     * Form import barang dari template Excel.
     */
    public function importForm()
    {
        return view('master.barang.import');
    }

    /**
     * Import barang dari Excel.
     */
    public function importSubmit(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file.required' => 'File Excel wajib diunggah',
            'file.mimes' => 'Format file harus xlsx/xls/csv',
        ]);

        $import = new BarangsImport($request->user());

        try {
            DB::beginTransaction();
            Excel::import($import, $request->file('file'));
            DB::commit();

            return redirect()->route('barangs.index')
                ->with('success', 'Import barang berhasil: ' . $import->getCreatedCount() . ' barang dibuat.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->back()
                ->with('error', 'Import gagal: ' . $e->getMessage());
        }
    }

    // Form konfigurasi label barcode
    public function labelForm(string $id)
    {
        $barang = $this->applyPenyediaScope(Barang::query(), Auth::user())->findOrFail($id);
        $defaults = [
            'width_mm' => (int) request('width_mm', 50),
            'height_mm' => (int) request('height_mm', 20),
            'per_row' => (int) request('per_row', 2),
            'copies' => (int) request('copies', 2),
        ];
        return view('master.barang.label', compact('barang', 'defaults'));
    }

    // Hasil cetak barcode
    public function barcode(string $id)
    {
        $barang = $this->applyPenyediaScope(Barang::query(), Auth::user())->findOrFail($id);
        $widthMm = max(10, (int) request('width_mm', 50));
        $heightMm = max(10, (int) request('height_mm', 50));
        $perRow = max(1, (int) request('per_row', 3));
        $copies = max(1, (int) request('copies', $perRow * 4));
        $gapMm = max(0, (int) request('gap_mm', 0));
        $marginMm = max(0, (int) request('margin_mm', 0));

        $qrData = $barang->kode_barang ?: ($barang->barcode_barang ?: (string) $barang->id);
        $qrDataUri = BarangLabel::qrSvgDataUri($qrData);
        $label = BarangLabel::tataLetak((string) $barang->nama_barang, $widthMm, $heightMm);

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

        // $barangs = Barang::get();
        // $qrDataUris = [];
        // foreach ($barangs as $barang) {
        //     $codeText = $barang->kode_barang ?? ($barang->barcode_barang ?? $barang->id);
        //     $qrCode = QrCode::format('png')
        //         ->size(200)
        //         ->margin(1)
        //         ->generate($codeText);
        //     $qrDataUris[$barang->id] = 'data:image/png;base64,' . base64_encode($qrCode);
        // }


        // // resources\views\inbound\purchase_orders\barcode.blade.php


        // $pdf = Pdf::loadView('inbound.purchase_orders.barcode', [
        //     'barangs' => $barangs,
        //     'qrDataUris' => $qrDataUris,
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


        $pdf = Pdf::loadView('master.barang.barcode', [
            'barang' => $barang,
            'qr' => $qrDataUri,
            'label' => $label,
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
    }

    // App\Http\Controllers\BarangController.php

public function barcodeAutoPrint(string $id)
{
    $barang = $this->applyPenyediaScope(Barang::query(), \Auth::user())->findOrFail($id);

    // ambil query params agar konsisten dengan URL biasa
    $widthMm  = max(10, (int) request('width_mm', 50));
    $heightMm = max(10, (int) request('height_mm', 20));
    $perRow   = max(1,  (int) request('per_row', 2));
    $copies   = max(1,  (int) request('copies', 12));
    $gapMm    = max(0,  (int) request('gap_mm', 0));
    $marginMm = max(0,  (int) request('margin_mm', 0));

    // bangun URL PDF yang sudah Anda punya (aksi barcode() yang stream PDF)
    $pdfUrl = route('barangs.barcode', ['id' => $id]) . '?' . http_build_query([
        'width_mm'  => $widthMm,
        'height_mm' => $heightMm,
        'per_row'   => $perRow,
        'copies'    => $copies,
        'gap_mm'    => $gapMm,
        'margin_mm' => $marginMm,
        // cache buster
        '_t'        => time(),
    ]);

    return view('master.barang.barcode-autoprint', compact('pdfUrl', 'barang'));
}


}
