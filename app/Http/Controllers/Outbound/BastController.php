<?php

namespace App\Http\Controllers\Outbound;

use App\Http\Controllers\Controller;
use App\Http\Requests\BastRequest;
use App\Models\Bast;
use App\Models\BastCustomer;
use App\Models\BastDokumen;
use App\Models\Customer;
use App\Models\Kota;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BastController extends Controller
{
    public const PER_PAGE = [10, 25, 50, 100];

    private const DISK = 'public';

    public function __construct()
    {
        $this->middleware('permission:view.basts')->only(['index', 'show', 'dokumen']);
        $this->middleware('permission:create.basts')->only(['create', 'store']);
        $this->middleware('permission:edit.basts')->only(['edit', 'update']);
        $this->middleware('permission:create.basts,edit.basts')->only(['sekolah']);
        $this->middleware('permission:delete.basts')->only(['destroy']);
    }

    public function index(Request $request)
    {
        $filter = [
            'tanggal_from' => $this->tanggalValid($request->query('tanggal_from')),
            'tanggal_to' => $this->tanggalValid($request->query('tanggal_to')),
            'per_page' => $this->perPage($request->query('per_page')),
        ];

        $query = $this->bastQuery()
            ->when($filter['tanggal_from'], fn ($q, $tgl) => $q->whereDate('tanggal_serah', '>=', $tgl))
            ->when($filter['tanggal_to'], fn ($q, $tgl) => $q->whereDate('tanggal_serah', '<=', $tgl));

        // Total di tfoot menghitung semua BAST yang lolos filter, bukan hanya halaman ini.
        $totalSekolah = BastCustomer::query()->whereIn('bast_id', (clone $query)->select('basts.id'))->count();

        $basts = $query->withCount('customers')
            ->with('dokumens')
            ->orderByDesc('tanggal_serah')
            ->orderByDesc('jam_serah')
            ->orderByDesc('id')
            ->paginate($filter['per_page'])
            ->withQueryString();

        return view('outbound.bast.index', compact('basts', 'filter', 'totalSekolah'));
    }

    public function create(Request $request)
    {
        return view('outbound.bast.create', [
            'bast' => new Bast(['tanggal_serah' => now()->toDateString(), 'jam_serah' => now()->format('H:i')]),
            'terpilih' => $this->sekolahTerpilih($request->old('customer_ids', [])),
            'kotas' => $this->kotaPilihan(),
            'dokumenLama' => [],
            'batasUpload' => $this->batasUpload(),
        ]);
    }

    public function store(BastRequest $request)
    {
        $customerIds = $this->validasiSekolah($request->input('customer_ids'));
        $dokumen = $this->simpanFile($request->file('dokumen', []));

        try {
            DB::transaction(function () use ($request, $customerIds, $dokumen) {
                $bast = Bast::create([
                    'penyedia_id' => $request->user()?->penyedia_id,
                    'tanggal_serah' => $request->input('tanggal_serah'),
                    'jam_serah' => $request->input('jam_serah'),
                    'diterima_oleh' => $request->input('diterima_oleh'),
                ]);
                $bast->customers()->sync($customerIds);
                $bast->dokumens()->createMany($dokumen);
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete(array_column($dokumen, 'path'));
            throw $e;
        }

        return redirect()->route('basts.index')
            ->with('success', 'Serah terima BAST untuk '.count($customerIds).' sekolah berhasil disimpan.');
    }

    public function show(string $id)
    {
        $bast = $this->bastQuery()->with(['customers.kota', 'creator', 'updater', 'dokumens'])->findOrFail($id);

        return view('outbound.bast.show', compact('bast'));
    }

    public function edit(Request $request, string $id)
    {
        $bast = $this->bastQuery()->with(['customers.kota', 'dokumens'])->findOrFail($id);
        $terpilih = $request->old('customer_ids')
            ? $this->sekolahTerpilih($request->old('customer_ids'))
            : $this->formatSekolah($bast->customers);

        return view('outbound.bast.edit', [
            'bast' => $bast,
            'terpilih' => $terpilih,
            'kotas' => $this->kotaPilihan(),
            'dokumenLama' => $bast->dokumens->map->dataPratinjau()->values()->all(),
            'batasUpload' => $this->batasUpload(),
        ]);
    }

    public function update(BastRequest $request, string $id)
    {
        $bast = $this->bastQuery()->with('dokumens')->findOrFail($id);
        $customerIds = $this->validasiSekolah($request->input('customer_ids'), $bast->id);

        $idHapus = collect((array) $request->input('hapus_dokumen', []))->map(fn ($id) => (int) $id);
        $dihapus = $bast->dokumens->whereIn('id', $idHapus)->values();
        $fileBaru = $request->file('dokumen', []);

        $jumlahAkhir = $bast->dokumens->count() - $dihapus->count() + count($fileBaru);
        if ($jumlahAkhir < 1) {
            throw ValidationException::withMessages([
                'dokumen' => 'Minimal satu dokumen BAST harus tersimpan. Tambahkan file baru sebelum menghapus semua dokumen lama.',
            ]);
        }
        if ($jumlahAkhir > BastDokumen::MAKS_PER_BAST) {
            throw ValidationException::withMessages([
                'dokumen' => 'Maksimal '.BastDokumen::MAKS_PER_BAST.' dokumen per BAST. Hapus sebagian dokumen lama atau kurangi file baru.',
            ]);
        }

        $dokumenBaru = $this->simpanFile($fileBaru, (int) $bast->dokumens->max('urutan') + 1);

        try {
            DB::transaction(function () use ($request, $bast, $customerIds, $dihapus, $dokumenBaru) {
                $bast->update($request->only(['tanggal_serah', 'jam_serah', 'diterima_oleh']));
                $bast->customers()->sync($customerIds);
                $dihapus->each->delete();
                $bast->dokumens()->createMany($dokumenBaru);
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete(array_column($dokumenBaru, 'path'));
            throw $e;
        }

        // File dokumen yang dihapus baru dibuang setelah perubahannya tersimpan.
        Storage::disk(self::DISK)->delete($dihapus->pluck('path')->all());

        return redirect()->route('basts.index')->with('success', 'Serah terima BAST berhasil diperbarui.');
    }

    public function destroy(string $id): JsonResponse
    {
        $bast = $this->bastQuery()->findOrFail($id);
        // Soft delete: sekolahnya otomatis bisa dipilih lagi di BAST lain, dokumen tetap disimpan.
        $bast->delete();

        return response()->json([
            'success' => true,
            'message' => 'Serah terima BAST tanggal '.$bast->tanggal_serah->format('d-m-Y').' berhasil dihapus.',
        ]);
    }

    public function dokumen(string $id, ?string $dokumenId = null)
    {
        $bast = $this->bastQuery()->findOrFail($id);
        // Tautan lama tanpa nomor dokumen tetap membuka dokumen pertama.
        $dokumen = $dokumenId
            ? $bast->dokumens()->findOrFail($dokumenId)
            : $bast->dokumens()->firstOrFail();
        abort_unless(Storage::disk(self::DISK)->exists($dokumen->path), 404, 'Dokumen tidak ditemukan.');

        return Storage::disk(self::DISK)->response($dokumen->path, $dokumen->nama);
    }

    /**
     * Daftar sekolah untuk modal pilih sekolah: hanya yang belum punya BAST dan belum dicentang di form.
     */
    public function sekolah(Request $request): JsonResponse
    {
        $kecuali = collect((array) $request->query('kecuali', []))->map(fn ($id) => (int) $id)->filter()->values();
        $bastId = (int) $request->query('bast_id') ?: null;
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $kotaId = (int) $request->query('kota_id');

        $sekolah = $this->customerQuery()
            ->with('kota:id,nama_kota')
            ->whereNotIn('customers.id', Bast::customerIdsTerpakai($bastId))
            ->when($kecuali->isNotEmpty(), fn ($q) => $q->whereNotIn('customers.id', $kecuali))
            ->when($kotaId > 0, fn ($q) => $q->where('customers.kota_id', $kotaId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('customers.nama_customer', 'like', "%{$search}%")
                        ->orWhere('customers.npsn', 'like', "%{$search}%");
                });
            })
            ->orderBy('customers.nama_customer')
            ->orderBy('customers.id')
            ->paginate($this->perPage($request->query('per_page')), ['customers.*']);

        return response()->json([
            'data' => $this->formatSekolah($sekolah->getCollection()),
            'meta' => [
                'current_page' => $sekolah->currentPage(),
                'last_page' => $sekolah->lastPage(),
                'per_page' => $sekolah->perPage(),
                'total' => $sekolah->total(),
                'from' => $sekolah->firstItem() ?? 0,
                'to' => $sekolah->lastItem() ?? 0,
            ],
        ]);
    }

    private function bastQuery()
    {
        return $this->applyPenyediaScope(Bast::query());
    }

    /**
     * Simpan file upload ke disk, kembalikan data barisnya dengan urutan mulai $urutanAwal.
     * Kalau salah satu gagal disimpan, file yang sudah terlanjur tersimpan dibuang lagi.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array<int, array{path: string, nama: string, ukuran: int, urutan: int}>
     */
    private function simpanFile(array $files, int $urutanAwal = 1): array
    {
        $tersimpan = [];
        try {
            foreach (array_values($files) as $i => $file) {
                $nama = mb_substr($file->getClientOriginalName(), 0, 255);
                $path = $file->store('media/bast', self::DISK);
                if ($path === false) {
                    throw new \RuntimeException("Dokumen {$nama} gagal disimpan.");
                }
                $tersimpan[] = [
                    'path' => $path,
                    'nama' => $nama,
                    'ukuran' => (int) $file->getSize(),
                    'urutan' => $urutanAwal + $i,
                ];
            }
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete(array_column($tersimpan, 'path'));
            throw $e;
        }

        return $tersimpan;
    }

    /**
     * Batas upload yang benar-benar berlaku di form: aturan BAST, dipersempit lagi oleh php.ini
     * server supaya pengguna diberi tahu sebelum kiriman ditolak server.
     *
     * @return array{maks_file: int, maks_ukuran: int, maks_kiriman: int}
     */
    private function batasUpload(): array
    {
        $kiriman = $this->bytesIni(ini_get('post_max_size'));

        return [
            'maks_file' => BastDokumen::MAKS_PER_BAST,
            'maks_ukuran' => (int) min(BastDokumen::MAKS_UKURAN_KB * 1024, UploadedFile::getMaxFilesize()),
            // 0 berarti tanpa batas. Sisakan sedikit ruang untuk isian form lainnya.
            'maks_kiriman' => $kiriman > 0 ? max(0, $kiriman - 256 * 1024) : 0,
        ];
    }

    /** Nilai ukuran php.ini seperti "8M" atau "1G" dalam byte; 0 berarti tanpa batas. */
    private function bytesIni(string|false $nilai): int
    {
        $nilai = trim((string) $nilai);
        if ($nilai === '' || (float) $nilai <= 0) {
            return 0;
        }

        $angka = (float) $nilai;

        return (int) match (strtolower(substr($nilai, -1))) {
            'g' => $angka * 1024 ** 3,
            'm' => $angka * 1024 ** 2,
            'k' => $angka * 1024,
            default => $angka,
        };
    }

    private function customerQuery()
    {
        return $this->applyPenyediaScope(Customer::query());
    }

    /**
     * Pastikan sekolah ada di lingkup penyedia user dan belum tercatat di BAST lain.
     *
     * @return array<int, int>
     */
    private function validasiSekolah(array $customerIds, ?int $bastId = null): array
    {
        $ids = collect($customerIds)->map(fn ($id) => (int) $id)->unique()->values();

        $ada = $this->customerQuery()->whereIn('customers.id', $ids)->pluck('customers.id');
        if ($ada->count() !== $ids->count()) {
            throw ValidationException::withMessages(['customer_ids' => 'Ada sekolah yang tidak ditemukan.']);
        }

        $bentrok = $this->customerQuery()
            ->whereIn('customers.id', $ids)
            ->whereIn('customers.id', Bast::customerIdsTerpakai($bastId))
            ->pluck('nama_customer');
        if ($bentrok->isNotEmpty()) {
            throw ValidationException::withMessages([
                'customer_ids' => 'Sekolah berikut sudah tercatat di BAST lain: '.$bentrok->implode(', ').'.',
            ]);
        }

        return $ids->all();
    }

    private function sekolahTerpilih(array $customerIds): Collection
    {
        $ids = collect($customerIds)->map(fn ($id) => (int) $id)->filter();
        if ($ids->isEmpty()) {
            return collect();
        }

        return $this->formatSekolah(
            $this->customerQuery()->with('kota:id,nama_kota')->whereIn('customers.id', $ids)->orderBy('nama_customer')->get()
        );
    }

    private function formatSekolah(Collection $customers): Collection
    {
        return $customers->map(fn (Customer $c) => [
            'id' => $c->id,
            'npsn' => $c->npsn ?: '-',
            'nama' => $c->nama_customer ?: '-',
            'kota' => $c->kota?->nama_kota ?: '-',
        ])->values();
    }

    /** Pilihan kota di modal: hanya kota yang punya sekolah di lingkup penyedia. */
    private function kotaPilihan(): Collection
    {
        return Kota::query()
            ->whereIn('id', $this->customerQuery()->whereNotNull('kota_id')->select('kota_id'))
            ->orderBy('nama_kota')
            ->get(['id', 'nama_kota']);
    }

    private function perPage($nilai): int
    {
        $nilai = (int) $nilai;

        return in_array($nilai, self::PER_PAGE, true) ? $nilai : self::PER_PAGE[0];
    }

    private function tanggalValid($nilai): string
    {
        $nilai = is_string($nilai) ? trim($nilai) : '';
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return '';
        }
        $tanggal = \DateTimeImmutable::createFromFormat('!Y-m-d', $nilai);

        return $tanggal && $tanggal->format('Y-m-d') === $nilai ? $nilai : '';
    }
}
