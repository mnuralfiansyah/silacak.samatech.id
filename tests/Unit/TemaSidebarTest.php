<?php

namespace Tests\Unit;

use App\Support\TemaSidebar;
use PHPUnit\Framework\TestCase;

/**
 * Semua tema sidebar harus terbaca: teks dan latar tidak boleh bentrok. Diuji dengan rasio kontras
 * WCAG 2 (minimal 4.5:1 untuk teks biasa) di semua keadaan menu: biasa, hover, menu aktif, dan
 * submenu aktif. Tema baru yang tidak lolos membuat tes ini gagal.
 */
class TemaSidebarTest extends TestCase
{
    public function test_rumus_kontras_sesuai_wcag(): void
    {
        $this->assertEqualsWithDelta(21.0, TemaSidebar::kontras('#000000', '#ffffff'), 0.01);
        $this->assertEqualsWithDelta(1.0, TemaSidebar::kontras('#3d9970', '#3d9970'), 0.0001);
        $this->assertEqualsWithDelta(4.54, TemaSidebar::kontras('#767676', '#ffffff'), 0.01);
    }

    public function test_semua_tema_teksnya_kontras_dengan_latar_di_semua_keadaan(): void
    {
        $this->assertGreaterThanOrEqual(60, count(TemaSidebar::TEMA), 'Pilihan tema harus banyak.');
        $gelap = count(array_filter(array_keys(TemaSidebar::TEMA), fn ($k) => TemaSidebar::warna($k)['gelap']));
        $this->assertGreaterThanOrEqual(25, $gelap, 'Tema latar gelap');
        $this->assertGreaterThanOrEqual(25, count(TemaSidebar::TEMA) - $gelap, 'Tema latar terang');

        foreach (array_keys(TemaSidebar::TEMA) as $kunci) {
            $w = TemaSidebar::warna($kunci);
            foreach (['latar', 'teks', 'aksen', 'aksen_teks', 'hover', 'sub'] as $k) {
                $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $w[$k], "{$kunci}.{$k}");
            }

            foreach ([
                'teks di latar' => [$w['teks'], $w['latar']],
                'teks saat hover' => [$w['teks'], $w['hover']],
                'teks submenu aktif' => [$w['teks'], $w['sub']],
                'teks menu aktif' => [$w['aksen_teks'], $w['aksen']],
            ] as $keadaan => [$depan, $belakang]) {
                $rasio = TemaSidebar::kontras($depan, $belakang);
                $this->assertGreaterThanOrEqual(TemaSidebar::KONTRAS_MINIMAL, $rasio,
                    sprintf('Tema %s: %s hanya %.2f:1 (%s di %s).', $kunci, $keadaan, $rasio, $depan, $belakang));
            }
        }
    }

    public function test_tema_yang_mungkin_sudah_dipakai_proyek_tidak_berubah(): void
    {
        $lama = [
            'biru_tua' => ['Biru Tua', '#0d3b66', '#f1f6fb', '#f4d35e'], 'nila' => ['Nila', '#1a237e', '#eceefb', '#9fa8da'],
            'toska_tua' => ['Toska Tua', '#004d4d', '#e6f7f7', '#4fd1c5'], 'hijau_hutan' => ['Hijau Hutan', '#1b4332', '#edf7f0', '#95d5b2'],
            'zaitun_tua' => ['Zaitun Tua', '#3a4a1f', '#f2f5ea', '#c5d86d'], 'merah_marun' => ['Merah Marun', '#5c1a1b', '#fbeeee', '#f4a261'],
            'ungu_tua' => ['Ungu Tua', '#3c1f5c', '#f3eefa', '#c9a7eb'], 'coklat_kopi' => ['Coklat Kopi', '#3e2723', '#f7efe9', '#d7a86e'],
            'abu_baja' => ['Abu Baja', '#2b2d42', '#edf2f4', '#8d99ae'], 'hitam' => ['Hitam Elegan', '#121212', '#f5f5f5', '#ffb703'],
            'putih_biru' => ['Putih Biru', '#ffffff', '#1f2d3d', '#0b5ed7'], 'biru_muda' => ['Biru Muda', '#e8f1fb', '#16324f', '#1d5fa8'],
            'hijau_muda' => ['Hijau Muda', '#eaf7ee', '#1d3b2a', '#1e7b45'], 'krem' => ['Krem', '#fdf6e3', '#3b2f1e', '#8a5a00'],
            'jingga_muda' => ['Jingga Muda', '#fff2e5', '#4a2a0a', '#b35400'], 'merah_muda' => ['Merah Muda', '#fdecef', '#4a1621', '#b02a4a'],
            'lavender' => ['Lavender', '#f1ecfa', '#2e1f4a', '#6a3fb5'], 'abu_muda' => ['Abu Muda', '#f2f4f6', '#222831', '#495057'],
        ];

        foreach ($lama as $kunci => $warna) {
            $this->assertSame($warna, TemaSidebar::TEMA[$kunci] ?? null, "Tema {$kunci} jangan diubah atau dihapus: mungkin sudah dipakai proyek.");
        }
    }

    public function test_data_pratinjau_berisi_bawaan_dan_semua_tema_dengan_kontrasnya(): void
    {
        $p = TemaSidebar::pratinjau();

        $this->assertSame(['', ...array_keys(TemaSidebar::TEMA)], array_keys($p));
        // Tampilan bawaan sekarang: menu aktif putih di atas hijau zaitun, di bawah standar.
        $this->assertSame('Bawaan', $p['']['nama']);
        $this->assertSame(TemaSidebar::BAWAAN, $p['']['kelas']);
        $this->assertSame('', $p['']['css']);
        $this->assertFalse($p['']['lolos']);
        $this->assertLessThan(4.5, $p['']['kontras']['aktif']);

        foreach (array_keys(TemaSidebar::TEMA) as $kunci) {
            $this->assertTrue($p[$kunci]['lolos'], $kunci);
            $this->assertSame(TemaSidebar::kelas($kunci), $p[$kunci]['kelas']);
            $this->assertSame(['latar', 'teks', 'aksen', 'aksen_teks', 'hover', 'sub'], array_keys($p[$kunci]['warna']));
        }
    }

    public function test_nama_tema_unik_dan_tema_kosong_memakai_tampilan_bawaan(): void
    {
        $nama = array_column(TemaSidebar::TEMA, 0);
        $this->assertSame(count($nama), count(array_unique($nama)));

        $this->assertSame(TemaSidebar::BAWAAN, TemaSidebar::kelas(null));
        $this->assertSame(TemaSidebar::BAWAAN, TemaSidebar::kelas('tidak_ada'));
        $this->assertSame('', TemaSidebar::css(null));

        $this->assertSame('sidebar-dark-primary tema-sidebar tema-sidebar-hijau_hutan', TemaSidebar::kelas('hijau_hutan'));
        $this->assertSame('sidebar-light-primary tema-sidebar tema-sidebar-krem', TemaSidebar::kelas('krem'));
        $this->assertStringContainsString('.main-sidebar.tema-sidebar-hijau_hutan', TemaSidebar::css('hijau_hutan'));
        $this->assertStringContainsString('#1b4332', TemaSidebar::css('hijau_hutan'));
    }
}
