<?php

namespace Tests\Feature\Concerns;

use App\Models\Proyek;
use App\Models\User;
use App\Support\ProyekAktif;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

/**
 * Data uji order sekolah per proyek: proyek srg (standar) dan kubar (rakitan), order, sorting,
 * surat jalan, dan berita acara. Semua ditulis langsung ke tabel supaya keadaan datanya persis.
 */
trait OrderSekolahProyek
{
    private int $urutUji = 0;

    /** @var array<string, int> */
    private array $barangUji = [];

    private ?int $kurirUji = null;

    /**
     * Proyek pertama (dibuat migrasi) jadi srg bertipe standar; kubar dibuat bertipe rakitan.
     *
     * @return array{0: Proyek, 1: Proyek}
     */
    protected function proyekSrgDanKubar(): array
    {
        $srg = Proyek::query()->orderBy('id')->firstOrFail();
        $srg->update([
            'kode' => 'srg',
            'nama_aplikasi' => 'SILACAK SRG',
            'nama_perusahaan' => 'PT. SRG',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-01-01',
        ]);
        $kubar = Proyek::query()->create([
            'kode' => 'kubar',
            'nama_aplikasi' => 'SILACAK KUBAR',
            'nama_perusahaan' => 'PT. KUBAR',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-01-01',
        ]);
        $kubar->forceFill(['tipe' => Proyek::TIPE_RAKITAN])->save();
        ProyekAktif::lupakanCache();

        return [$srg->fresh(), $kubar->fresh()];
    }

    /** Superadmin global; proyek aktifnya dipilih lewat sesi (lihat sesiProyek()). */
    protected function superadminUji(): User
    {
        Role::findOrCreate('superadmin', 'web');
        $user = User::forceCreate([
            'name' => 'Superadmin Uji',
            'username' => 'superadmin_uji',
            'email' => 'superadmin@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
        ]);
        $user->assignRole('superadmin');

        return $user;
    }

    protected function sesiProyek(Proyek $proyek): array
    {
        return [ProyekAktif::SESSION_KEY => $proyek->id];
    }

    /**
     * Order sekolah dengan qty per nama barang. $kota opsional untuk rangkuman kabupaten/kota.
     *
     * @return array{id: int, customer_id: int, proyek_id: int, nama: string, lines: array<string, int>}
     */
    protected function orderUji(Proyek $proyek, string $sekolah, array $qty, int $siswa = 10, ?int $kotaId = null): array
    {
        $waktu = ['created_at' => now(), 'updated_at' => now()];
        $customerId = DB::table('customers')->insertGetId([
            'proyek_id' => $proyek->id,
            'nama_customer' => $sekolah,
            'kota_id' => $kotaId,
        ] + $waktu);
        $orderId = DB::table('customer_orders')->insertGetId([
            'proyek_id' => $proyek->id,
            'nomor' => 'CO-' . strtoupper($proyek->kode) . '-' . str_pad((string) (++$this->urutUji), 4, '0', STR_PAD_LEFT),
            'tanggal' => '2026-09-01',
            'customer_id' => $customerId,
            'nama_customer' => $sekolah,
            'jumlah_qty' => array_sum($qty),
            'jumlah_siswa' => $siswa,
            'is_verified' => 1,
        ] + $waktu);

        $order = ['id' => $orderId, 'customer_id' => $customerId, 'proyek_id' => $proyek->id, 'nama' => $sekolah, 'lines' => []];
        foreach ($qty as $nama => $jumlah) {
            $order['lines'][$nama] = $this->barisOrderUji($order, $this->barangUji($proyek, $nama), $jumlah);
        }

        return $order;
    }

    protected function barisOrderUji(array $order, int $barangId, int $qty, ?int $parentId = null, ?int $varianId = null): int
    {
        return DB::table('customer_order_barangs')->insertGetId([
            'customer_order_id' => $order['id'],
            'barang_id' => $barangId,
            'barang_varian_id' => $varianId,
            'parent_id' => $parentId,
            'qty' => $qty,
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function barangUji(Proyek $proyek, string $nama): int
    {
        return $this->barangUji[$proyek->id . '|' . $nama] ??= DB::table('barangs')->insertGetId([
            'proyek_id' => $proyek->id,
            'kode_barang' => 'BRG-' . $proyek->kode . '-' . (count($this->barangUji) + 1),
            'nama_barang' => $nama,
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function varianUji(int $barangId, string $nama): int
    {
        return DB::table('barang_varians')->insertGetId([
            'barang_id' => $barangId,
            'nama_varian' => $nama,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Satu sorting (pengeluaran) berisi qty per nama barang; mengembalikan id pengeluarannya. */
    protected function sortingUji(array $order, array $qty): int
    {
        $proyek = Proyek::query()->findOrFail($order['proyek_id']);
        $pengeluaranId = $this->pengeluaranUji($order);
        foreach ($qty as $nama => $jumlah) {
            $this->barisSortingUji($pengeluaranId, $this->barangUji($proyek, $nama), $jumlah, $order['lines'][$nama] ?? null);
        }

        return $pengeluaranId;
    }

    protected function pengeluaranUji(array $order): int
    {
        return DB::table('pengeluarans')->insertGetId([
            'proyek_id' => $order['proyek_id'],
            'nomor' => 'OUT-UJI-' . (++$this->urutUji),
            'customer_order_id' => $order['id'],
            'customer_id' => $order['customer_id'],
            'nama_customer' => $order['nama'],
            'tanggal' => '2026-09-10',
            'is_verified' => 1,
            'jumlah_koli' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function barisSortingUji(int $pengeluaranId, int $barangId, int $qty, ?int $customerOrderBarangId = null, ?int $parentId = null, ?int $varianId = null): int
    {
        return DB::table('pengeluaran_barangs')->insertGetId([
            'pengeluaran_id' => $pengeluaranId,
            'customer_order_barang_id' => $customerOrderBarangId,
            'barang_id' => $barangId,
            'barang_varian_id' => $varianId,
            'parent_id' => $parentId,
            'qty' => $qty,
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Surat jalan berisi sorting-sorting itu. Bawaannya sudah diverifikasi, belum diterima. */
    protected function suratJalanUji(array $order, array $pengeluaranIds, bool $verifikasi = true, bool $diterima = false): int
    {
        $this->kurirUji ??= DB::table('kurirs')->insertGetId(['nama_kurir' => 'Kurir Uji', 'created_at' => now(), 'updated_at' => now()]);
        $id = DB::table('surat_jalan_customers')->insertGetId([
            'proyek_id' => $order['proyek_id'],
            'nomor_surat_jalan' => 'SJC-UJI-' . str_pad((string) (++$this->urutUji), 4, '0', STR_PAD_LEFT),
            'tanggal' => '2026-09-12',
            'customer_order_id' => $order['id'],
            'customer_id' => $order['customer_id'],
            'nama_customer' => $order['nama'],
            'nomor_pengeluaran_barang' => 'CO-UJI',
            'kurir_id' => $this->kurirUji,
            'nama_kurir' => 'Kurir Uji',
            'jumlah_koli' => 1,
            'rincian_koli' => '',
            'status_pengiriman' => $verifikasi ? 'verified' : null,
            'is_verifikasi' => $verifikasi ? 1 : 0,
            'is_terima' => $diterima ? 1 : 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        foreach ($pengeluaranIds as $pengeluaranId) {
            DB::table('surat_jalan_customer_pengeluaran')->insert([
                'surat_jalan_customer_id' => $id,
                'pengeluaran_id' => $pengeluaranId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $id;
    }

    /** Berita acara (bukti terima) dari sekolah: diunggah, dan bila $divalidasi sudah divalidasi admin. */
    protected function beritaAcaraUji(array $order, bool $divalidasi = true): void
    {
        DB::table('customer_orders')->where('id', $order['id'])->update([
            'bukti_terima_uploaded_at' => '2026-09-14 09:00:00',
            'bukti_terima_validated_at' => $divalidasi ? '2026-09-14 10:00:00' : null,
        ]);
    }

    /** Teks PDF FPDF (isi operator Tj), satu sel per baris; sama dengan RincianOrderSekolahTest. */
    protected function teksPdf(string $pdf): string
    {
        $this->assertStringStartsWith('%PDF', $pdf);
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $stream);
        $teks = '';
        foreach ($stream[1] as $isi) {
            $buka = @gzuncompress($isi);
            $isi = $buka === false ? $isi : $buka;
            preg_match_all('/\((.*?)(?<!\\\\)\) Tj/s', $isi, $potongan);
            $teks .= implode("\n", $potongan[1]) . "\n";
        }

        return $teks;
    }

    /** Isi file Excel hasil unduhan per sheet (baris x kolom, rumus tidak dihitung); file sementaranya dihapus. */
    protected function bacaUnduhanXlsx(\Illuminate\Testing\TestResponse $response): array
    {
        $path = $response->assertOk()->baseResponse->getFile()->getPathname();
        $buku = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        @unlink($path);
        $sheets = [];
        foreach ($buku->getAllSheets() as $sheet) {
            $sheets[$sheet->getTitle()] = $sheet->toArray(null, false, false, false);
        }

        return $sheets;
    }
}
