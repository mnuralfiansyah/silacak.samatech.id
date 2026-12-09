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
        $this->assertGreaterThanOrEqual(100, count(TemaSidebar::TEMA), 'Pilihan tema harus banyak.');
        $semua = array_map(fn ($k) => TemaSidebar::warna($k), array_combine(array_keys(TemaSidebar::TEMA), array_keys(TemaSidebar::TEMA)));
        $polos = array_filter($semua, fn ($w) => ! $w['gradasi']);
        $gradasi = array_filter($semua, fn ($w) => $w['gradasi']);
        $this->assertGreaterThanOrEqual(25, count(array_filter($polos, fn ($w) => $w['gelap'])), 'Tema latar gelap');
        $this->assertGreaterThanOrEqual(25, count(array_filter($polos, fn ($w) => ! $w['gelap'])), 'Tema latar terang');
        $this->assertGreaterThanOrEqual(15, count(array_filter($gradasi, fn ($w) => ! $w['gelap'])), 'Tema cerah bergradasi, teks gelap');
        $this->assertGreaterThanOrEqual(25, count(array_filter($gradasi, fn ($w) => $w['gelap'])), 'Tema gradasi warna, teks putih');

        foreach ($semua as $kunci => $w) {
            foreach (['latar', 'latar2', 'teks', 'aksen', 'aksen_teks'] as $k) {
                $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $w[$k], "{$kunci}.{$k}");
            }
            foreach (['hover', 'sub'] as $k) {
                $this->assertMatchesRegularExpression($w['gradasi'] ? '/^rgba\(\d{1,3}, \d{1,3}, \d{1,3}, 0\.\d+\)$/' : '/^#[0-9a-f]{6}$/', $w[$k], "{$kunci}.{$k}");
            }

            // Latar di bawah teks: satu warna, atau setiap titik gradasi (dengan lapisan hover/submenu).
            $latar = TemaSidebar::latarDiBawahTeks($w);
            foreach (['teks di latar' => 'teks', 'teks saat hover' => 'hover', 'teks submenu aktif' => 'sub'] as $keadaan => $lapis) {
                foreach ($latar[$lapis] as $belakang) {
                    $rasio = TemaSidebar::kontras($w['teks'], $belakang);
                    $this->assertGreaterThanOrEqual(TemaSidebar::KONTRAS_MINIMAL, $rasio,
                        sprintf('Tema %s: %s hanya %.2f:1 (%s di %s).', $kunci, $keadaan, $rasio, $w['teks'], $belakang));
                }
            }
            $rasio = TemaSidebar::kontras($w['aksen_teks'], $w['aksen']);
            $this->assertGreaterThanOrEqual(TemaSidebar::KONTRAS_MINIMAL, $rasio, sprintf('Tema %s: teks menu aktif hanya %.2f:1.', $kunci, $rasio));
        }
    }

    public function test_tema_gradasi_diuji_di_sepanjang_gradasi_dan_lapisannya_menaikkan_kontras(): void
    {
        $kuning = TemaSidebar::warna('kuning_cerah');
        $this->assertTrue($kuning['gradasi']);
        $this->assertFalse($kuning['gelap'], 'Teks gelap di latar kuning: dasar sidebar terang.');
        $this->assertSame('linear-gradient(160deg, #ffd54f 0%, #f5a000 100%)', $kuning['latar_css']);
        $this->assertSame(['rgba(255, 255, 255, 0.35)', 'rgba(255, 255, 255, 0.55)'], [$kuning['hover'], $kuning['sub']]);

        $latar = TemaSidebar::latarDiBawahTeks($kuning);
        $this->assertCount(21, $latar['teks']);
        $this->assertSame(['#ffd54f', '#f5a000'], [$latar['teks'][0], $latar['teks'][20]]);
        // Lapisan putih 35% di atas ujung atas gradasi.
        $this->assertSame(TemaSidebar::campur('#ffd54f', '#ffffff', 0.35), $latar['hover'][0]);
        foreach ($latar['teks'] as $i => $warna) {
            $this->assertGreaterThan(TemaSidebar::kontras($kuning['teks'], $warna), TemaSidebar::kontras($kuning['teks'], $latar['hover'][$i]));
        }

        $biru = TemaSidebar::warna('biru_cerah');
        $this->assertTrue($biru['gelap'], 'Teks putih: dasar sidebar gelap.');
        $this->assertSame(['rgba(0, 0, 0, 0.15)', 'rgba(0, 0, 0, 0.25)'], [$biru['hover'], $biru['sub']]);
        $this->assertSame('sidebar-dark-primary tema-sidebar tema-sidebar-biru_cerah', TemaSidebar::kelas('biru_cerah'));
        $this->assertSame('sidebar-light-primary tema-sidebar tema-sidebar-kuning_cerah', TemaSidebar::kelas('kuning_cerah'));

        // Warna asli kartu Distribusi di Dashboard (#3b93ff) terlalu terang untuk teks putih ukuran menu.
        $this->assertLessThan(TemaSidebar::KONTRAS_MINIMAL, TemaSidebar::kontras('#ffffff', '#3b93ff'));
        $this->assertGreaterThanOrEqual(TemaSidebar::KONTRAS_MINIMAL, TemaSidebar::kontrasTerendah($biru)['teks']);

        $css = TemaSidebar::css('biru_cerah');
        $this->assertStringContainsString('.main-sidebar.tema-sidebar-biru_cerah { background: linear-gradient(160deg, #1f6fe8 0%, #0a3d91 100%) !important; }', $css);
        $this->assertStringContainsString('.main-sidebar.tema-sidebar-biru_cerah .brand-link { background: transparent !important; }', $css);
        $this->assertStringContainsString('background-color: rgba(0, 0, 0, 0.15) !important', $css);
        $this->assertStringContainsString('box-shadow: 0 2px 6px rgba(0, 0, 0, .18) !important', $css);
        // Tema polos tetap seperti sebelumnya.
        $this->assertStringContainsString('.main-sidebar.tema-sidebar-hijau_hutan, .main-sidebar.tema-sidebar-hijau_hutan .brand-link { background-color: #1b4332 !important; }', TemaSidebar::css('hijau_hutan'));
        $this->assertStringContainsString('box-shadow: none !important', TemaSidebar::css('hijau_hutan'));
    }

    public function test_setiap_tema_masuk_tepat_satu_keluarga_warna(): void
    {
        $anggota = array_merge(...array_values(TemaSidebar::KELUARGA_TEMA));
        $this->assertSame(array_keys(TemaSidebar::KELUARGA), array_keys(TemaSidebar::KELUARGA_TEMA));
        $this->assertSame([], array_values(array_diff(array_keys(TemaSidebar::TEMA), $anggota)), 'Tema baru belum dimasukkan ke keluarga warna.');
        $this->assertSame([], array_values(array_diff($anggota, array_keys(TemaSidebar::TEMA))), 'Keluarga warna berisi tema yang tidak ada.');
        $this->assertSame(count($anggota), count(array_unique($anggota)), 'Satu tema hanya boleh di satu keluarga.');

        foreach (['kuning_cerah' => 'kuning', 'biru_cerah' => 'biru', 'hijau_hutan' => 'hijau', 'toska_cerah' => 'toska', 'krem' => 'kuning',
            'merah_menyala' => 'merah', 'ceri' => 'pink', 'kopi_hitam' => 'cokelat', 'hitam' => 'netral', 'galaksi' => 'ungu'] as $kunci => $keluarga) {
            $this->assertSame($keluarga, TemaSidebar::keluarga($kunci), $kunci);
        }
        $this->assertNull(TemaSidebar::keluarga(null));
        $this->assertNull(TemaSidebar::keluarga('tidak_ada'));
    }

    public function test_gaya_dan_keterangan_tema(): void
    {
        $this->assertSame('cerah', TemaSidebar::gaya(TemaSidebar::warna('kuning_cerah')));
        $this->assertSame('cerah', TemaSidebar::gaya(TemaSidebar::warna('biru_cerah')));
        $this->assertSame('lembut', TemaSidebar::gaya(TemaSidebar::warna('krem')));
        $this->assertSame('gelap', TemaSidebar::gaya(TemaSidebar::warna('hijau_hutan')));

        $p = TemaSidebar::pratinjau();
        $this->assertSame('Kuning · Cerah (gradasi, teks gelap)', $p['kuning_cerah']['ket']);
        $this->assertSame('Biru · Cerah (gradasi, teks putih)', $p['biru_cerah']['ket']);
        $this->assertSame('Hijau · Gelap (latar gelap polos)', $p['hijau_hutan']['ket']);
        $this->assertSame('Kuning · Lembut (latar terang polos)', $p['krem']['ket']);
        $this->assertSame(['keluarga' => null, 'gaya' => null, 'ket' => 'Tampilan awal aplikasi, tanpa tema'],
            array_intersect_key($p[''], array_flip(['keluarga', 'gaya', 'ket'])));
    }

    public function test_form_menampilkan_tema_per_keluarga_urut_lembut_cerah_gelap_lalu_terang_ke_gelap(): void
    {
        $perKeluarga = TemaSidebar::perKeluarga(TemaSidebar::pratinjau());

        $this->assertSame(array_keys(TemaSidebar::KELUARGA), array_keys($perKeluarga));
        $this->assertSame(count(TemaSidebar::TEMA), array_sum(array_map('count', $perKeluarga)), 'Setiap tema muncul tepat sekali, tanpa bawaan.');

        $urutanGaya = array_flip(array_keys(TemaSidebar::GAYA));
        $terang = fn (string $k) => (TemaSidebar::luminans(TemaSidebar::warna($k)['latar']) + TemaSidebar::luminans(TemaSidebar::warna($k)['latar2'])) / 2;
        foreach ($perKeluarga as $keluarga => $daftar) {
            $this->assertNotEmpty($daftar, $keluarga);
            $kunci = array_keys($daftar);
            for ($i = 1; $i < count($kunci); $i++) {
                [$a, $b] = [$kunci[$i - 1], $kunci[$i]];
                $gayaA = $urutanGaya[$daftar[$a]['gaya']];
                $gayaB = $urutanGaya[$daftar[$b]['gaya']];
                $this->assertTrue($gayaA < $gayaB || ($gayaA === $gayaB && $terang($a) >= $terang($b)), "{$keluarga}: {$a} sebelum {$b}");
            }
        }
        // Biru: dari pastel, gradasi cerah, sampai biru gelap.
        $biru = array_keys($perKeluarga['biru']);
        $this->assertSame('lembut', $perKeluarga['biru'][$biru[0]]['gaya']);
        $this->assertSame('gelap', $perKeluarga['biru'][end($biru)]['gaya']);
        $this->assertLessThan(array_search('biru_cerah', $biru), array_search('langit_siang', $biru), 'Gradasi teks gelap (lebih terang) dulu.');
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
            $this->assertSame(['latar', 'latar2', 'latar_css', 'teks', 'aksen', 'aksen_teks', 'hover', 'sub'], array_keys($p[$kunci]['warna']));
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
