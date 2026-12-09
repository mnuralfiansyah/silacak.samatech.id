<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Daftar Sorting Barang: baris total jumlah koli di bawah tabel, untuk semua data yang
 * lolos filter (bukan hanya halaman ini).
 */
class SortingTotalKoliTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private int $customerId;

    private int $urut = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('superadmin', 'web');
        $this->admin = User::forceCreate([
            'name' => 'Admin Uji',
            'username' => 'admin_uji',
            'email' => 'admin@uji.test',
            'password' => bcrypt('rahasia'),
            'email_verified_at' => now(),
        ]);
        $this->admin->assignRole('superadmin');

        $this->customerId = DB::table('customers')->insertGetId([
            'nama_customer' => 'SD NEGERI UJI 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_total_koli_semua_data_dan_halaman_ini(): void
    {
        $this->sorting(3);
        $this->sorting(5);
        $this->sorting(7);
        $this->sorting(1200, verified: false);
        $this->sorting(100, dihapus: true);

        $response = $this->actingAs($this->admin)
            ->get(route('pengeluaran_barangs.index', ['per_page' => 2]))
            ->assertOk()
            ->assertSee('class="tfoot-koli"', false)
            ->assertSee('Total koli halaman ini')
            ->assertSee('(semua 4 data)');

        // Urutan terbaru dulu: halaman 1 berisi sorting 1.200 dan 7 koli.
        $this->assertSame('1.207', $this->angkaTfoot($response->getContent(), 'Total koli halaman ini'));
        $this->assertSame('1.215', $this->angkaTfoot($response->getContent(), 'Total jumlah koli'));
    }

    public function test_total_koli_mengikuti_filter_dan_satu_halaman_tanpa_baris_halaman_ini(): void
    {
        $this->sorting(3);
        $this->sorting(5);
        $this->sorting(9, verified: false);

        $response = $this->actingAs($this->admin)
            ->get(route('pengeluaran_barangs.index', ['is_verified' => 1]))
            ->assertOk()
            ->assertDontSee('Total koli halaman ini')
            ->assertDontSee('(semua');

        $this->assertSame('8', $this->angkaTfoot($response->getContent(), 'Total jumlah koli'));
    }

    public function test_tanpa_data_tidak_ada_baris_total(): void
    {
        $this->actingAs($this->admin)
            ->get(route('pengeluaran_barangs.index'))
            ->assertOk()
            ->assertSee('Tidak ada data pengeluaran')
            ->assertDontSee('class="tfoot-koli"', false);
    }

    /** Angka di sel sesudah label baris tfoot. */
    private function angkaTfoot(string $html, string $label): string
    {
        $tfoot = substr($html, (int) strpos($html, 'class="tfoot-koli"'));
        $this->assertSame(1, preg_match('/' . preg_quote($label, '/') . '.*?<\/th>\s*<th>([^<]*)<\/th>/s', $tfoot, $cocok), 'Baris ' . $label . ' tidak ada.');

        return trim($cocok[1]);
    }

    private function sorting(int $koli, bool $verified = true, bool $dihapus = false): void
    {
        $waktu = now()->addMinutes(++$this->urut);
        DB::table('pengeluarans')->insert([
            'nomor' => 'OUT-UJI-' . $this->urut,
            'customer_id' => $this->customerId,
            'nama_customer' => 'SD NEGERI UJI 1',
            'tanggal' => '2026-12-09',
            'is_verified' => $verified ? 1 : 0,
            'jumlah_koli' => $koli,
            'created_at' => $waktu,
            'updated_at' => $waktu,
            'deleted_at' => $dihapus ? $waktu : null,
        ]);
    }
}
