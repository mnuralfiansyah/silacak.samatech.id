<?php

namespace App\Support;

/**
 * Tema sidebar per proyek, supaya pengguna langsung tahu sedang berada di proyek mana.
 *
 * Tiap tema cukup tiga warna: latar, teks, dan aksen (menu aktif). Warna hover dan submenu aktif
 * diturunkan dari latar + teks, dan warna teks menu aktif dipilih hitam/putih mana yang paling
 * kontras dengan aksen. Semua kombinasi diuji (TemaSidebarTest) minimal 4.5:1 menurut WCAG,
 * jadi teks selalu terbaca.
 *
 * Tema gradasi punya warna latar kedua (latar memudar dari atas ke bawah, seperti kartu status di
 * Dashboard). Hover dan submenu aktifnya berupa lapisan tembus pandang yang menjauhi warna teks
 * (gelap di bawah teks putih, putih di bawah teks gelap), jadi kontrasnya selalu naik. Kontras
 * diuji di setiap titik gradasi.
 *
 * Di form proyek tema dipilih lewat panel: disaring per keluarga warna (KELUARGA_TEMA) dan gaya
 * (lembut/cerah/gelap), dan di tiap keluarga urut dari terang ke gelap (perKeluarga).
 *
 * Proyek tanpa tema (null) memakai tampilan bawaan (sidebar-light-olive) seperti sebelumnya.
 */
class TemaSidebar
{
    /** Kelas AdminLTE untuk proyek yang belum memilih tema. */
    public const BAWAAN = 'sidebar-light-olive';

    /** Rasio kontras minimal WCAG untuk teks biasa. */
    public const KONTRAS_MINIMAL = 4.5;

    /**
     * kunci => [nama, latar, teks, aksen] atau [nama, latar atas, teks, aksen, latar bawah] untuk tema
     * gradasi. Kunci yang sudah dipakai proyek jangan diubah atau dihapus.
     */
    public const TEMA = [
        // Latar gelap (35)
        'merah_cabai' => ['Merah Cabai', '#7a1212', '#fdecec', '#ffd166'],
        'coklat_kopi' => ['Coklat Kopi', '#3e2723', '#f7efe9', '#d7a86e'],
        'bata' => ['Bata', '#6b2a17', '#fdf0ea', '#ffb38a'],
        'kopi_hitam' => ['Kopi Hitam', '#1c1410', '#f5ede6', '#c8a27a'],
        'tembaga' => ['Tembaga', '#5a3215', '#fbf1e8', '#e9a66b'],
        'kayu_jati' => ['Kayu Jati', '#5d3a1a', '#faf1e6', '#f0b35b'],
        'coklat_tanah' => ['Coklat Tanah', '#4b3621', '#f6efe6', '#e0b97a'],
        'emas_tua' => ['Emas Tua', '#4d3b0a', '#fbf6e6', '#f2c94c'],
        'zaitun_tua' => ['Zaitun Tua', '#3a4a1f', '#f2f5ea', '#c5d86d'],
        'hijau_lumut' => ['Hijau Lumut', '#2f3e1f', '#f0f5e8', '#a7c957'],
        'hijau_hutan' => ['Hijau Hutan', '#1b4332', '#edf7f0', '#95d5b2'],
        'hijau_pinus' => ['Hijau Pinus', '#12372a', '#e9f5ef', '#f4d35e'],
        'hijau_botol' => ['Hijau Botol', '#0b3d2e', '#eaf6f1', '#52d6a1'],
        'zamrud' => ['Zamrud', '#064e3b', '#e8f8f2', '#6ee7b7'],
        'toska_tua' => ['Toska Tua', '#004d4d', '#e6f7f7', '#4fd1c5'],
        'laut_dalam' => ['Laut Dalam', '#003845', '#e6f6f9', '#ffb4a2'],
        'biru_petrol' => ['Biru Petrol', '#0b3c49', '#e7f4f7', '#7dd3e8'],
        'biru_baja' => ['Biru Baja', '#1f3a4d', '#ecf2f6', '#9cc3dd'],
        'biru_laut' => ['Biru Laut', '#0c2d48', '#eaf2f9', '#5fa8e8'],
        'biru_tua' => ['Biru Tua', '#0d3b66', '#f1f6fb', '#f4d35e'],
        'batu_tulis' => ['Batu Tulis', '#334155', '#f1f5f9', '#94a3b8'],
        'biru_malam' => ['Biru Malam', '#0b1d3a', '#e9eef8', '#82aaff'],
        'malam' => ['Malam Berbintang', '#0f172a', '#e2e8f0', '#facc15'],
        'nila' => ['Nila', '#1a237e', '#eceefb', '#9fa8da'],
        'abu_baja' => ['Abu Baja', '#2b2d42', '#edf2f4', '#8d99ae'],
        'indigo_gelap' => ['Indigo Gelap', '#2a1b5e', '#efecfa', '#a99bf2'],
        'ungu_tua' => ['Ungu Tua', '#3c1f5c', '#f3eefa', '#c9a7eb'],
        'terong' => ['Terong', '#3d1438', '#f9ecf7', '#e48fd6'],
        'lembayung' => ['Lembayung Senja', '#4a2545', '#fbeef8', '#ffb86b'],
        'magenta_tua' => ['Magenta Tua', '#5c0f3d', '#fcebf4', '#ff8cc6'],
        'merah_anggur' => ['Merah Anggur', '#4a0e1f', '#fdeef2', '#ff8fab'],
        'merah_marun' => ['Merah Marun', '#5c1a1b', '#fbeeee', '#f4a261'],
        'hitam' => ['Hitam Elegan', '#121212', '#f5f5f5', '#ffb703'],
        'abu_asap' => ['Abu Asap', '#3a3f44', '#f1f3f4', '#74c0fc'],
        'grafit' => ['Grafit', '#26282b', '#f1f3f5', '#4dabf7'],
        // Latar terang (32)
        'koral' => ['Koral', '#fff0ee', '#4a1c18', '#c23b30'],
        'salem' => ['Salem', '#fdeeea', '#4b1d14', '#c0392b'],
        'persik' => ['Persik', '#fff1ea', '#4a2617', '#b04a22'],
        'jingga_muda' => ['Jingga Muda', '#fff2e5', '#4a2a0a', '#b35400'],
        'kopi_susu' => ['Kopi Susu', '#f5ebe0', '#3d2b1f', '#7f5539'],
        'pasir' => ['Pasir', '#f6efe2', '#3e3322', '#8a6a3b'],
        'krem' => ['Krem', '#fdf6e3', '#3b2f1e', '#8a5a00'],
        'kunyit' => ['Kunyit', '#fff6db', '#44330a', '#946000'],
        'lemon' => ['Lemon', '#fffbe0', '#3d3500', '#7a6400'],
        'gading' => ['Gading', '#fffff0', '#3a3524', '#8b6d1f'],
        'zaitun_muda' => ['Zaitun Muda', '#f4f6e9', '#323b12', '#6b7a1a'],
        'teh_hijau' => ['Teh Hijau', '#f1f6e4', '#2f3b12', '#5d7a12'],
        'sage' => ['Sage', '#eef2ea', '#2c3a24', '#4f6f3a'],
        'pucuk_daun' => ['Pucuk Daun', '#f0f9e8', '#213a10', '#3f7d20'],
        'hijau_muda' => ['Hijau Muda', '#eaf7ee', '#1d3b2a', '#1e7b45'],
        'mint' => ['Mint', '#e8f8f1', '#123d2c', '#0f7a50'],
        'toska_muda' => ['Toska Muda', '#e6f7f6', '#0f3b39', '#0f7c75'],
        'biru_es' => ['Biru Es', '#eef7fb', '#12313f', '#1b6f9b'],
        'langit' => ['Langit Cerah', '#e6f4fd', '#0f2f48', '#1769aa'],
        'abu_muda' => ['Abu Muda', '#f2f4f6', '#222831', '#495057'],
        'awan' => ['Awan Putih', '#fafbfc', '#24292f', '#0969da'],
        'biru_muda' => ['Biru Muda', '#e8f1fb', '#16324f', '#1d5fa8'],
        'biru_pastel' => ['Biru Pastel', '#edf2ff', '#1e2a5a', '#3b5bdb'],
        'ungu_pastel' => ['Ungu Pastel', '#f3f0ff', '#2d2160', '#6741d9'],
        'lavender' => ['Lavender', '#f1ecfa', '#2e1f4a', '#6a3fb5'],
        'lilac' => ['Lilac', '#f6effa', '#3a2447', '#8e44ad'],
        'fuchsia_muda' => ['Fuchsia Muda', '#fdeefc', '#4a1446', '#a61e9b'],
        'mawar' => ['Mawar', '#fdf0f4', '#4a1830', '#b8336a'],
        'merah_muda' => ['Merah Muda', '#fdecef', '#4a1621', '#b02a4a'],
        'putih_biru' => ['Putih Biru', '#ffffff', '#1f2d3d', '#0b5ed7'],
        'abu_hangat' => ['Abu Hangat', '#f3f1ee', '#33302b', '#6b5e4e'],
        'perak' => ['Perak', '#eceff1', '#263238', '#455a64'],
        // Cerah, gradasi, teks gelap (17). Kuning Cerah = warna kartu Antrian Sorting.
        'kuning_cerah' => ['Kuning Cerah', '#ffd54f', '#3d2c00', '#3d2c00', '#f5a000'],
        'matahari' => ['Matahari Pagi', '#ffe259', '#3b2400', '#3b2400', '#ffa751'],
        'jeruk_segar' => ['Jeruk Segar', '#ffc371', '#3a1a00', '#3a1a00', '#ff8a3d'],
        'es_jeruk' => ['Es Jeruk', '#f6d365', '#3d1f05', '#3d1f05', '#fda085'],
        'lemon_segar' => ['Lemon Segar', '#fff59d', '#3d3500', '#3d3500', '#ffd600'],
        'lemon_lime' => ['Lemon Lime', '#f9f871', '#253a0a', '#253a0a', '#a8e063'],
        'hijau_lime' => ['Hijau Lime', '#d4fc79', '#1d3a10', '#1d3a10', '#96e6a1'],
        'daun_muda' => ['Daun Muda', '#b9f6ca', '#0c3a22', '#0c3a22', '#5fd68b'],
        'mint_segar' => ['Mint Segar', '#a8edea', '#0b3b33', '#0b3b33', '#5ee7c5'],
        'cyan_cerah' => ['Cyan Cerah', '#a5f3fc', '#083344', '#083344', '#22d3ee'],
        'langit_siang' => ['Langit Siang', '#b6e3ff', '#0b2545', '#0b2545', '#4facfe'],
        'biru_muda_cerah' => ['Biru Muda Cerah', '#c2e9fb', '#10264a', '#10264a', '#a1c4fd'],
        'lavender_cerah' => ['Lavender Cerah', '#e0c3fc', '#2a1250', '#2a1250', '#b39bfb'],
        'permen_kapas' => ['Permen Kapas', '#fbc2eb', '#4a0e2e', '#4a0e2e', '#f7a1c4'],
        'persik_cerah' => ['Persik Cerah', '#ffd3a5', '#3f1d05', '#3f1d05', '#fd9853'],
        'fajar_pastel' => ['Fajar Pastel', '#fbd786', '#3d1414', '#3d1414', '#f7797d'],
        'semangka' => ['Semangka', '#ffb199', '#3d0a14', '#3d0a14', '#ff6b81'],
        // Gradasi warna, teks putih (27). Biru, toska, hijau, merah, dan abu dari kartu status Dashboard;
        // ujung atasnya sedikit lebih pekat supaya teks putih ukuran menu tetap 4.5:1.
        'biru_cerah' => ['Biru Cerah', '#1f6fe8', '#ffffff', '#ffd54f', '#0a3d91'],
        'toska_cerah' => ['Toska Cerah', '#0a7d8f', '#ffffff', '#ffffff', '#075561'],
        'hijau_segar' => ['Hijau Segar', '#1b8239', '#ffffff', '#ffffff', '#0f5a26'],
        'merah_menyala' => ['Merah Menyala', '#e01b1b', '#ffffff', '#ffd54f', '#a10b0b'],
        'abu_slate' => ['Abu Slate', '#5b6b82', '#ffffff', '#ffffff', '#334155'],
        'ungu_cerah' => ['Ungu Cerah', '#7c3aed', '#ffffff', '#ffffff', '#4c1d95'],
        'indigo_cerah' => ['Indigo Cerah', '#4f46e5', '#ffffff', '#ffd54f', '#312e81'],
        'magenta_cerah' => ['Magenta', '#d6246e', '#ffffff', '#ffffff', '#8e1150'],
        'ceri' => ['Ceri', '#db2777', '#ffffff', '#ffffff', '#9d174d'],
        'mawar_merah' => ['Mawar Merah', '#be123c', '#ffffff', '#ffffff', '#881337'],
        'oranye_bakar' => ['Oranye Bakar', '#c2410c', '#ffffff', '#ffffff', '#8a2c06'],
        'karamel' => ['Karamel', '#b45309', '#ffffff', '#ffffff', '#78350f'],
        'api' => ['Api', '#b91c1c', '#ffffff', '#ffd54f', '#c2410c'],
        'senja' => ['Senja', '#c2410c', '#ffffff', '#ffd54f', '#9d174d'],
        'fajar_ungu' => ['Fajar Ungu', '#6d28d9', '#ffffff', '#ffffff', '#be185d'],
        'anggur' => ['Anggur', '#86198f', '#ffffff', '#f0abfc', '#4a044e'],
        'biru_ungu' => ['Biru Ungu', '#2563eb', '#ffffff', '#ffffff', '#7c3aed'],
        'biru_elektrik' => ['Biru Elektrik', '#1d4ed8', '#ffffff', '#67e8f9', '#1e3a8a'],
        'kobalt' => ['Kobalt', '#0047ab', '#ffffff', '#ffd54f', '#002e6e'],
        'samudra' => ['Samudra', '#0369a1', '#ffffff', '#ffd54f', '#1e3a8a'],
        'ombak' => ['Ombak', '#0e7490', '#ffffff', '#ffffff', '#1d4ed8'],
        'aurora' => ['Aurora', '#0f766e', '#ffffff', '#ffffff', '#1e40af'],
        'teal_ungu' => ['Teal Ungu', '#0f766e', '#ffffff', '#ffffff', '#6d28d9'],
        'hijau_toska' => ['Hijau Toska', '#15803d', '#ffffff', '#ffffff', '#0e7490'],
        'zamrud_cerah' => ['Zamrud Cerah', '#047857', '#ffffff', '#ffffff', '#064e3b'],
        'hutan_tropis' => ['Hutan Tropis', '#166534', '#ffffff', '#fde047', '#065f46'],
        'galaksi' => ['Galaksi', '#312e81', '#ffffff', '#f472b6', '#0f172a'],
    ];

    /**
     * Keluarga warna untuk menyaring pilihan di form, urut pelangi:
     * kunci => [label, warna penanda di tombol saring, kata lain untuk pencarian].
     */
    public const KELUARGA = [
        'merah' => ['Merah', '#dc3545', 'red'],
        'oranye' => ['Oranye', '#fd7e14', 'jingga orange peach'],
        'kuning' => ['Kuning', '#ffc107', 'yellow emas'],
        'hijau' => ['Hijau', '#28a745', 'green'],
        'toska' => ['Toska', '#14b8a6', 'tosca teal cyan'],
        'biru' => ['Biru', '#1f6fe8', 'blue navy'],
        'ungu' => ['Ungu', '#6f42c1', 'purple violet'],
        'pink' => ['Pink', '#e83e8c', 'merah muda magenta'],
        'cokelat' => ['Cokelat', '#8d5a3b', 'coklat brown'],
        'netral' => ['Abu & netral', 'linear-gradient(135deg, #f8f9fa 50%, #343a40 50%)', 'abu putih hitam gray'],
    ];

    /**
     * Anggota tiap keluarga menurut warna latarnya. Setiap tema wajib masuk tepat satu keluarga
     * (diuji TemaSidebarTest); tema baru jangan lupa ditambahkan di sini.
     */
    public const KELUARGA_TEMA = [
        'merah' => ['koral', 'salem', 'semangka', 'merah_menyala', 'api', 'mawar_merah', 'merah_cabai', 'merah_marun', 'merah_anggur'],
        'oranye' => ['persik', 'jingga_muda', 'jeruk_segar', 'es_jeruk', 'persik_cerah', 'fajar_pastel', 'oranye_bakar', 'senja'],
        'kuning' => ['krem', 'kunyit', 'lemon', 'gading', 'kuning_cerah', 'matahari', 'lemon_segar', 'lemon_lime', 'emas_tua'],
        'hijau' => [
            'zaitun_muda', 'teh_hijau', 'sage', 'pucuk_daun', 'hijau_muda', 'mint', 'hijau_lime', 'daun_muda', 'hijau_segar',
            'hijau_toska', 'zamrud_cerah', 'hutan_tropis', 'zaitun_tua', 'hijau_lumut', 'hijau_hutan', 'hijau_pinus', 'hijau_botol', 'zamrud',
        ],
        'toska' => ['toska_muda', 'mint_segar', 'cyan_cerah', 'toska_cerah', 'ombak', 'aurora', 'teal_ungu', 'toska_tua', 'laut_dalam'],
        'biru' => [
            'biru_es', 'langit', 'biru_muda', 'biru_pastel', 'langit_siang', 'biru_muda_cerah', 'biru_cerah', 'biru_ungu', 'biru_elektrik',
            'kobalt', 'samudra', 'biru_petrol', 'biru_baja', 'biru_laut', 'biru_tua', 'biru_malam', 'malam', 'nila',
        ],
        'ungu' => [
            'ungu_pastel', 'lavender', 'lilac', 'lavender_cerah', 'ungu_cerah', 'indigo_cerah', 'fajar_ungu', 'anggur', 'galaksi',
            'indigo_gelap', 'ungu_tua', 'terong', 'lembayung',
        ],
        'pink' => ['fuchsia_muda', 'mawar', 'merah_muda', 'permen_kapas', 'magenta_cerah', 'ceri', 'magenta_tua'],
        'cokelat' => ['kopi_susu', 'pasir', 'karamel', 'coklat_kopi', 'bata', 'kopi_hitam', 'tembaga', 'kayu_jati', 'coklat_tanah'],
        'netral' => ['putih_biru', 'awan', 'abu_muda', 'abu_hangat', 'perak', 'abu_slate', 'batu_tulis', 'abu_baja', 'hitam', 'abu_asap', 'grafit'],
    ];

    /**
     * Gaya tema, urutannya juga urutan di tiap keluarga: kunci => [label, keterangan].
     * Lembut = latar terang polos, cerah = latar bergradasi, gelap = latar gelap polos.
     */
    public const GAYA = [
        'lembut' => ['Lembut', 'latar terang polos'],
        'cerah' => ['Cerah', 'gradasi'],
        'gelap' => ['Gelap', 'latar gelap polos'],
    ];

    /** Warna tampilan bawaan AdminLTE sidebar-light-olive, untuk pratinjau dan perbandingan. */
    public const WARNA_BAWAAN = [
        'nama' => 'Bawaan', 'latar' => '#ffffff', 'latar2' => '#ffffff', 'latar_css' => '#ffffff', 'teks' => '#343a40',
        'aksen' => '#3d9970', 'aksen_teks' => '#ffffff', 'hover' => '#f0f1f2', 'sub' => '#e9ecef', 'gelap' => false, 'gradasi' => false,
    ];

    /** Arah gradasi latar: dari atas (sedikit dari kiri) ke bawah. */
    private const SUDUT_GRADASI = '160deg';

    /** Jumlah langkah saat menguji kontras di sepanjang gradasi (0..n). */
    private const LANGKAH_GRADASI = 20;

    /**
     * Lapisan hover dan submenu aktif tema gradasi: [warna lapisan, tebal hover, tebal submenu].
     * Di bawah teks terang lapisannya gelap, di bawah teks gelap lapisannya putih.
     */
    private const LAPIS_TEKS_TERANG = ['#000000', 0.15, 0.25];

    private const LAPIS_TEKS_GELAP = ['#ffffff', 0.35, 0.55];

    /**
     * Data pratinjau semua pilihan (kunci '' = bawaan): nama, keluarga warna, gaya, keterangan singkat,
     * kelas dan CSS untuk menu samping, warna untuk contoh mini, dan rasio kontrasnya.
     *
     * @return array<string, array{nama: string, keluarga: ?string, gaya: ?string, ket: string, kelas: string, css: string, warna: array<string, string>, kontras: array<string, float>, lolos: bool}>
     */
    public static function pratinjau(): array
    {
        $hasil = ['' => self::dataPratinjau(null, self::WARNA_BAWAAN)];
        foreach (array_keys(self::TEMA) as $kunci) {
            $hasil[$kunci] = self::dataPratinjau($kunci, self::warna($kunci));
        }

        return $hasil;
    }

    /**
     * Tema untuk form per keluarga warna (urut pelangi). Di tiap keluarga urut lembut, cerah, lalu gelap,
     * dan di dalam gaya yang sama dari latar paling terang ke paling gelap, seperti deret palet warna.
     *
     * @return array<string, array<string, array>> keluarga => [kunci tema => data pratinjau]
     */
    public static function perKeluarga(array $pratinjau): array
    {
        $hasil = array_fill_keys(array_keys(self::KELUARGA), []);
        foreach (array_keys(self::TEMA) as $kunci) {
            $hasil[self::keluarga($kunci)][$kunci] = $pratinjau[$kunci];
        }

        $urutanGaya = array_flip(array_keys(self::GAYA));
        $terang = function (string $kunci): float {
            $w = self::warna($kunci);

            return (self::luminans($w['latar']) + self::luminans($w['latar2'])) / 2;
        };
        foreach ($hasil as &$daftar) {
            uksort($daftar, fn (string $a, string $b) => [$urutanGaya[$daftar[$a]['gaya']], $terang($b), $a]
                <=> [$urutanGaya[$daftar[$b]['gaya']], $terang($a), $b]);
        }
        unset($daftar);

        return $hasil;
    }

    /** Keluarga warna sebuah tema; null bila tema tidak dikenal. */
    public static function keluarga(?string $kunci): ?string
    {
        if (! self::ada($kunci)) {
            return null;
        }
        foreach (self::KELUARGA_TEMA as $keluarga => $anggota) {
            if (in_array($kunci, $anggota, true)) {
                return $keluarga;
            }
        }

        return 'netral';
    }

    /** Gaya tema: lembut (latar terang polos), cerah (gradasi), atau gelap (latar gelap polos). */
    public static function gaya(array $w): string
    {
        return $w['gradasi'] ? 'cerah' : ($w['gelap'] ? 'gelap' : 'lembut');
    }

    /** Keterangan singkat untuk pengguna, misalnya "Kuning · Cerah (gradasi, teks gelap)". */
    private static function keterangan(?string $kunci, array $w): string
    {
        if (! self::ada($kunci)) {
            return 'Tampilan awal aplikasi, tanpa tema';
        }
        [$gaya, $rinci] = self::GAYA[self::gaya($w)];
        if ($w['gradasi']) {
            $rinci .= ', teks ' . ($w['gelap'] ? 'putih' : 'gelap');
        }

        return self::KELUARGA[self::keluarga($kunci)][0] . " · {$gaya} ({$rinci})";
    }

    private static function dataPratinjau(?string $kunci, array $w): array
    {
        $kontras = self::kontrasTerendah($w);

        return [
            'nama' => $w['nama'],
            'keluarga' => self::keluarga($kunci),
            'gaya' => self::ada($kunci) ? self::gaya($w) : null,
            'ket' => self::keterangan($kunci, $w),
            'gelap' => (bool) $w['gelap'],
            'gradasi' => (bool) $w['gradasi'],
            'kelas' => self::kelas($kunci),
            'css' => self::css($kunci),
            'warna' => array_intersect_key($w, array_flip(['latar', 'latar2', 'latar_css', 'teks', 'aksen', 'aksen_teks', 'hover', 'sub'])),
            'kontras' => array_map(fn (float $rasio) => round($rasio, 1), $kontras),
            'lolos' => min($kontras) >= self::KONTRAS_MINIMAL,
        ];
    }

    /**
     * Kontras terendah teks di setiap keadaan menu: biasa, hover, submenu aktif (di sepanjang gradasi
     * bila tema bergradasi), dan menu aktif.
     *
     * @return array{teks: float, aktif: float, sub: float, hover: float}
     */
    public static function kontrasTerendah(array $w): array
    {
        $latar = self::latarDiBawahTeks($w);
        $terendah = fn (array $daftar) => min(array_map(fn (string $warna) => self::kontras($w['teks'], $warna), $daftar));

        return [
            'teks' => $terendah($latar['teks']),
            'aktif' => self::kontras($w['aksen_teks'], $w['aksen']),
            'sub' => $terendah($latar['sub']),
            'hover' => $terendah($latar['hover']),
        ];
    }

    /**
     * Warna latar yang benar-benar ada di bawah teks menu: biasa, hover, dan submenu aktif. Tema gradasi
     * diambil di beberapa titik sepanjang gradasinya, dengan lapisan hover/submenu di atasnya.
     *
     * @return array{teks: list<string>, hover: list<string>, sub: list<string>}
     */
    public static function latarDiBawahTeks(array $w): array
    {
        if (! $w['gradasi']) {
            return ['teks' => [$w['latar']], 'hover' => [$w['hover']], 'sub' => [$w['sub']]];
        }

        $titik = array_map(fn (int $i) => self::campur($w['latar'], $w['latar2'], $i / self::LANGKAH_GRADASI), range(0, self::LANGKAH_GRADASI));
        [$lapis, $hover, $sub] = self::lapis($w['teks']);

        return [
            'teks' => $titik,
            'hover' => array_map(fn (string $warna) => self::campur($warna, $lapis, $hover), $titik),
            'sub' => array_map(fn (string $warna) => self::campur($warna, $lapis, $sub), $titik),
        ];
    }

    public static function ada(?string $kunci): bool
    {
        return $kunci !== null && array_key_exists($kunci, self::TEMA);
    }

    /**
     * Warna lengkap satu tema. latar_css dipakai langsung sebagai background (warna atau gradasi);
     * hover dan sub berupa warna hex, atau rgba() tembus pandang untuk tema gradasi.
     *
     * @return array{nama: string, latar: string, latar2: string, latar_css: string, teks: string, aksen: string, aksen_teks: string, hover: string, sub: string, gelap: bool, gradasi: bool}|null
     */
    public static function warna(?string $kunci): ?array
    {
        if (! self::ada($kunci)) {
            return null;
        }
        [$nama, $latar, $teks, $aksen] = self::TEMA[$kunci];
        $latar2 = self::TEMA[$kunci][4] ?? null;
        $aksenTeks = self::kontras('#ffffff', $aksen) >= self::kontras('#111111', $aksen) ? '#ffffff' : '#111111';

        if ($latar2 === null) {
            return [
                'nama' => $nama,
                'latar' => $latar,
                'latar2' => $latar,
                'latar_css' => $latar,
                'teks' => $teks,
                'aksen' => $aksen,
                'aksen_teks' => $aksenTeks,
                'hover' => self::campur($latar, $teks, 0.12),
                'sub' => self::campur($latar, $teks, 0.18),
                'gelap' => self::luminans($latar) < 0.4,
                'gradasi' => false,
            ];
        }

        [$lapis, $hover, $sub] = self::lapis($teks);

        return [
            'nama' => $nama,
            'latar' => $latar,
            'latar2' => $latar2,
            'latar_css' => 'linear-gradient(' . self::SUDUT_GRADASI . ", {$latar} 0%, {$latar2} 100%)",
            'teks' => $teks,
            'aksen' => $aksen,
            'aksen_teks' => $aksenTeks,
            'hover' => self::rgba($lapis, $hover),
            'sub' => self::rgba($lapis, $sub),
            // Teks terang berarti latarnya gelap.
            'gelap' => self::luminans($teks) > 0.5,
            'gradasi' => true,
        ];
    }

    /** Kelas aside.main-sidebar: dasar AdminLTE gelap/terang ditambah kelas tema. */
    public static function kelas(?string $kunci): string
    {
        $w = self::warna($kunci);

        return $w ? ($w['gelap'] ? 'sidebar-dark-primary' : 'sidebar-light-primary') . ' tema-sidebar tema-sidebar-' . $kunci : self::BAWAAN;
    }

    /** CSS tema, atau string kosong untuk tampilan bawaan. */
    public static function css(?string $kunci): string
    {
        $w = self::warna($kunci);
        if (! $w) {
            return '';
        }
        $s = '.main-sidebar.tema-sidebar-' . $kunci;

        // Tema gradasi: gradasi di seluruh menu samping, logo tembus pandang di atasnya, dan menu aktif
        // diberi bayangan tipis supaya terangkat dari latar yang berwarna.
        $latar = $w['gradasi']
            ? "{$s} { background: {$w['latar_css']} !important; }\n{$s} .brand-link { background: transparent !important; }"
            : "{$s}, {$s} .brand-link { background-color: {$w['latar']} !important; }";
        $bayangan = $w['gradasi'] ? '0 2px 6px rgba(0, 0, 0, .18)' : 'none';

        return <<<CSS
{$latar}
{$s} .brand-link { border-bottom: 1px solid {$w['hover']} !important; }
{$s} .brand-link, {$s} .brand-link .brand-text, {$s} .nav-header,
{$s} .nav-sidebar .nav-link, {$s} .nav-sidebar .nav-link p, {$s} .nav-sidebar .nav-link .nav-icon, {$s} .nav-sidebar .nav-link .right { color: {$w['teks']} !important; }
{$s} .nav-sidebar .nav-link:hover, {$s} .nav-sidebar .nav-link:focus,
{$s} .nav-sidebar > .nav-item.menu-open > .nav-link:not(.active) { background-color: {$w['hover']} !important; color: {$w['teks']} !important; }
{$s} .nav-sidebar > .nav-item > .nav-link.active { background-color: {$w['aksen']} !important; box-shadow: {$bayangan} !important; }
{$s} .nav-sidebar > .nav-item > .nav-link.active, {$s} .nav-sidebar > .nav-item > .nav-link.active p,
{$s} .nav-sidebar > .nav-item > .nav-link.active .nav-icon, {$s} .nav-sidebar > .nav-item > .nav-link.active .right { color: {$w['aksen_teks']} !important; }
{$s} .nav-treeview > .nav-item > .nav-link.active { background-color: {$w['sub']} !important; }
{$s} .nav-treeview > .nav-item > .nav-link.active, {$s} .nav-treeview > .nav-item > .nav-link.active p,
{$s} .nav-treeview > .nav-item > .nav-link.active .nav-icon { color: {$w['teks']} !important; }
CSS;
    }

    /** Rasio kontras WCAG 2 antara dua warna hex. */
    public static function kontras(string $a, string $b): float
    {
        [$terang, $gelap] = [max(self::luminans($a), self::luminans($b)), min(self::luminans($a), self::luminans($b))];

        return ($terang + 0.05) / ($gelap + 0.05);
    }

    public static function luminans(string $hex): float
    {
        $c = array_map(function (float $x) {
            return $x <= 0.03928 ? $x / 12.92 : (($x + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    /** Campuran dua warna: $t = 0 sama dengan $a, 1 sama dengan $b. */
    public static function campur(string $a, string $b, float $t): string
    {
        $x = self::rgb($a);
        $y = self::rgb($b);

        return '#' . implode('', array_map(fn ($i) => sprintf('%02x', (int) round(($x[$i] * (1 - $t) + $y[$i] * $t) * 255)), [0, 1, 2]));
    }

    /** @return array{0: string, 1: float, 2: float} lapisan tema gradasi untuk warna teks ini */
    private static function lapis(string $teks): array
    {
        return self::luminans($teks) > 0.5 ? self::LAPIS_TEKS_TERANG : self::LAPIS_TEKS_GELAP;
    }

    private static function rgba(string $hex, float $alfa): string
    {
        $c = array_map(fn (float $x) => (int) round($x * 255), self::rgb($hex));

        return sprintf('rgba(%d, %d, %d, %s)', $c[0], $c[1], $c[2], rtrim(rtrim(number_format($alfa, 2, '.', ''), '0'), '.'));
    }

    /** @return array{0: float, 1: float, 2: float} komponen 0..1 */
    private static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)) / 255, hexdec(substr($hex, 2, 2)) / 255, hexdec(substr($hex, 4, 2)) / 255];
    }
}
