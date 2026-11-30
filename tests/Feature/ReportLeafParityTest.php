<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Pastikan pemilihan baris terkecil identik dengan NOT EXISTS yang dipakai
 * sebelum optimasi, termasuk pada data yang tidak biasa.
 */
class ReportLeafParityTest extends TestCase
{
    use RefreshDatabase;

    private int $customerId;

    private int $barangId;

    private int $orderId;

    private int $pengeluaranId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customerId = DB::table('customers')->insertGetId([
            'nama_customer' => 'Sekolah Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->barangId = DB::table('barangs')->insertGetId([
            'kode_barang' => 'BRG-UJI',
            'nama_barang' => 'Baju Uji',
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        [$this->orderId, $this->pengeluaranId] = $this->buatPemilik('A');
    }

    public static function tabelBaris(): array
    {
        return [
            'baris order' => ['customer_order_barangs'],
            'baris sorting' => ['pengeluaran_barangs'],
        ];
    }

    #[DataProvider('tabelBaris')]
    public function test_tanpa_anak_memakai_induk(string $table): void
    {
        $induk = $this->baris($table);

        $this->assertBarisSama($table, [$induk]);
    }

    #[DataProvider('tabelBaris')]
    public function test_anak_aktif_menggantikan_induk(string $table): void
    {
        $induk = $this->baris($table);
        $anak = $this->baris($table, $induk);

        $this->assertBarisSama($table, [$anak]);
    }

    #[DataProvider('tabelBaris')]
    public function test_banyak_anak_aktif_tidak_menduplikasi_hasil(string $table): void
    {
        $induk = $this->baris($table);
        $anakPertama = $this->baris($table, $induk);
        $anakKedua = $this->baris($table, $induk);

        $this->assertBarisSama($table, [$anakPertama, $anakKedua]);
    }

    #[DataProvider('tabelBaris')]
    public function test_anak_terhapus_tidak_menggantikan_induk(string $table): void
    {
        $induk = $this->baris($table);
        $this->baris($table, $induk, deleted: true);

        $this->assertBarisSama($table, [$induk]);
    }

    #[DataProvider('tabelBaris')]
    public function test_anak_aktif_dan_terhapus_hanya_memakai_anak_aktif(string $table): void
    {
        $induk = $this->baris($table);
        $anakAktif = $this->baris($table, $induk);
        $this->baris($table, $induk, deleted: true);

        $this->assertBarisSama($table, [$anakAktif]);
    }

    #[DataProvider('tabelBaris')]
    public function test_tiga_tingkat_beralih_ke_induk_saat_anak_dihapus(string $table): void
    {
        $akar = $this->baris($table);
        $tengah = $this->baris($table, $akar);
        $daun = $this->baris($table, $tengah);

        $this->assertBarisSama($table, [$daun]);

        DB::table($table)->where('id', $daun)->update(['deleted_at' => now()]);
        $this->assertBarisSama($table, [$tengah]);

        DB::table($table)->where('id', $tengah)->update(['deleted_at' => now()]);
        $this->assertBarisSama($table, [$akar]);
    }

    #[DataProvider('tabelBaris')]
    public function test_anak_aktif_dari_induk_terhapus_tetap_dihitung(string $table): void
    {
        $induk = $this->baris($table, deleted: true);
        $anak = $this->baris($table, $induk);

        $this->assertBarisSama($table, [$anak]);
    }

    #[DataProvider('tabelBaris')]
    public function test_anak_dari_pemilik_lain_tetap_menggantikan_induk(string $table): void
    {
        $induk = $this->baris($table);
        [$orderLain, $pengeluaranLain] = $this->buatPemilik('B');
        $anak = $this->baris(
            $table,
            $induk,
            ownerId: $table === 'customer_order_barangs' ? $orderLain : $pengeluaranLain
        );

        $this->assertBarisSama($table, [$anak]);
    }

    #[DataProvider('tabelBaris')]
    public function test_parent_id_null_tidak_menghilangkan_baris_lain(string $table): void
    {
        $induk = $this->baris($table);
        $tanpaAnak = $this->baris($table);
        $anak = $this->baris($table, $induk);

        $this->assertBarisSama($table, [$tanpaAnak, $anak]);
    }

    private function assertBarisSama(string $table, array $expected): void
    {
        sort($expected);

        $lama = DB::table($table . ' as baris')
            ->whereNull('baris.deleted_at')
            ->whereNotExists(function ($query) use ($table) {
                $query->selectRaw('1')
                    ->from($table . ' as anak')
                    ->whereColumn('anak.parent_id', 'baris.id')
                    ->whereNull('anak.deleted_at');
            })
            ->orderBy('baris.id')
            ->pluck('baris.id')
            ->all();

        $indukBeranak = DB::table($table)
            ->select('parent_id')
            ->whereNotNull('parent_id')
            ->whereNull('deleted_at')
            ->distinct();
        $baru = DB::table($table . ' as baris')
            ->leftJoinSub($indukBeranak, 'anak_aktif', 'anak_aktif.parent_id', '=', 'baris.id')
            ->whereNull('baris.deleted_at')
            ->whereNull('anak_aktif.parent_id')
            ->orderBy('baris.id')
            ->pluck('baris.id')
            ->all();

        $this->assertSame($expected, $lama, 'Fixture tidak sesuai hasil query lama.');
        $this->assertSame($lama, $baru, 'Hasil query baru berbeda dari query lama.');
    }

    private function baris(string $table, ?int $parentId = null, bool $deleted = false, ?int $ownerId = null): int
    {
        $ownerColumn = $table === 'customer_order_barangs' ? 'customer_order_id' : 'pengeluaran_id';

        return DB::table($table)->insertGetId([
            $ownerColumn => $ownerId ?? ($table === 'customer_order_barangs' ? $this->orderId : $this->pengeluaranId),
            'barang_id' => $this->barangId,
            'parent_id' => $parentId,
            'qty' => 1,
            'satuan' => 'pcs',
            'deleted_at' => $deleted ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function buatPemilik(string $kode): array
    {
        $orderId = DB::table('customer_orders')->insertGetId([
            'nomor' => 'CO-UJI-' . $kode,
            'tanggal' => '2026-09-01',
            'customer_id' => $this->customerId,
            'nama_customer' => 'Sekolah Uji',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $pengeluaranId = DB::table('pengeluarans')->insertGetId([
            'nomor' => 'OUT-UJI-' . $kode,
            'customer_order_id' => $orderId,
            'customer_id' => $this->customerId,
            'nama_customer' => 'Sekolah Uji',
            'tanggal' => '2026-09-10',
            'jumlah_koli' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$orderId, $pengeluaranId];
    }
}
