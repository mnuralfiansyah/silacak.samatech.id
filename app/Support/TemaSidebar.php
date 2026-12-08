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
 * Proyek tanpa tema (null) memakai tampilan bawaan (sidebar-light-olive) seperti sebelumnya.
 */
class TemaSidebar
{
    /** Kelas AdminLTE untuk proyek yang belum memilih tema. */
    public const BAWAAN = 'sidebar-light-olive';

    /** Rasio kontras minimal WCAG untuk teks biasa. */
    public const KONTRAS_MINIMAL = 4.5;

    /** kunci => [nama, latar, teks, aksen]. Kunci yang sudah dipakai proyek jangan diubah atau dihapus. */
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
    ];

    /** Warna tampilan bawaan AdminLTE sidebar-light-olive, untuk pratinjau dan perbandingan. */
    public const WARNA_BAWAAN = [
        'nama' => 'Bawaan', 'latar' => '#ffffff', 'teks' => '#343a40', 'aksen' => '#3d9970', 'aksen_teks' => '#ffffff',
        'hover' => '#f0f1f2', 'sub' => '#e9ecef', 'gelap' => false,
    ];

    /**
     * Data pratinjau semua pilihan (kunci '' = bawaan): nama, kelas dan CSS untuk menu samping,
     * warna untuk panel pratinjau, dan rasio kontrasnya.
     *
     * @return array<string, array{nama: string, kelas: string, css: string, warna: array<string, string>, kontras: array<string, float>, lolos: bool}>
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
     * Data pratinjau dikelompokkan untuk form: bawaan, latar gelap, latar terang.
     *
     * @return array<string, array<string, array>>
     */
    public static function kelompok(array $pratinjau): array
    {
        $tema = array_diff_key($pratinjau, ['' => 1]);

        return [
            'Bawaan (seperti sekarang)' => array_intersect_key($pratinjau, ['' => 1]),
            'Latar gelap' => array_filter($tema, fn ($t) => $t['gelap']),
            'Latar terang' => array_filter($tema, fn ($t) => ! $t['gelap']),
        ];
    }

    private static function dataPratinjau(?string $kunci, array $w): array
    {
        $kontras = [
            'teks' => round(self::kontras($w['teks'], $w['latar']), 1),
            'aktif' => round(self::kontras($w['aksen_teks'], $w['aksen']), 1),
            'sub' => round(self::kontras($w['teks'], $w['sub']), 1),
        ];

        return [
            'nama' => $w['nama'],
            'gelap' => (bool) $w['gelap'],
            'kelas' => self::kelas($kunci),
            'css' => self::css($kunci),
            'warna' => array_intersect_key($w, array_flip(['latar', 'teks', 'aksen', 'aksen_teks', 'hover', 'sub'])),
            'kontras' => $kontras,
            'lolos' => min($kontras) >= self::KONTRAS_MINIMAL,
        ];
    }

    public static function ada(?string $kunci): bool
    {
        return $kunci !== null && array_key_exists($kunci, self::TEMA);
    }

    /**
     * Warna lengkap satu tema.
     *
     * @return array{nama: string, latar: string, teks: string, aksen: string, aksen_teks: string, hover: string, sub: string, gelap: bool}|null
     */
    public static function warna(?string $kunci): ?array
    {
        if (! self::ada($kunci)) {
            return null;
        }
        [$nama, $latar, $teks, $aksen] = self::TEMA[$kunci];

        return [
            'nama' => $nama,
            'latar' => $latar,
            'teks' => $teks,
            'aksen' => $aksen,
            'aksen_teks' => self::kontras('#ffffff', $aksen) >= self::kontras('#111111', $aksen) ? '#ffffff' : '#111111',
            'hover' => self::campur($latar, $teks, 0.12),
            'sub' => self::campur($latar, $teks, 0.18),
            'gelap' => self::luminans($latar) < 0.4,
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

        return <<<CSS
{$s}, {$s} .brand-link { background-color: {$w['latar']} !important; }
{$s} .brand-link { border-bottom: 1px solid {$w['hover']} !important; }
{$s} .brand-link, {$s} .brand-link .brand-text, {$s} .nav-header,
{$s} .nav-sidebar .nav-link, {$s} .nav-sidebar .nav-link p, {$s} .nav-sidebar .nav-link .nav-icon, {$s} .nav-sidebar .nav-link .right { color: {$w['teks']} !important; }
{$s} .nav-sidebar .nav-link:hover, {$s} .nav-sidebar .nav-link:focus,
{$s} .nav-sidebar > .nav-item.menu-open > .nav-link:not(.active) { background-color: {$w['hover']} !important; color: {$w['teks']} !important; }
{$s} .nav-sidebar > .nav-item > .nav-link.active { background-color: {$w['aksen']} !important; box-shadow: none !important; }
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

    /** @return array{0: float, 1: float, 2: float} komponen 0..1 */
    private static function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        return [hexdec(substr($hex, 0, 2)) / 255, hexdec(substr($hex, 2, 2)) / 255, hexdec(substr($hex, 4, 2)) / 255];
    }
}
