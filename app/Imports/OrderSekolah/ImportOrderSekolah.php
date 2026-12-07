<?php

namespace App\Imports\OrderSekolah;

use App\Imports\Master\ImportMaster;
use App\Models\Barang;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderSiswa;
use App\Models\Siswa;
use App\Models\User;
use App\Support\ProyekAktif;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;
use Throwable;

/**
 * Import order sekolah dari daftar siswa (lihat TemplateOrderSekolah).
 *
 * Satu sheet, satu baris per siswa: Nama Sekolah, Nama Siswa, L/P, lalu
 *  - kolom "Ukuran <jenis>" untuk barang berukuran. Jenisnya diambil dari nama barang
 *    ("BAJU UK. 7", "SEPATU - UK. 24" -> Ukuran Baju, Ukuran Sepatu) sehingga berlaku untuk
 *    master barang proyek mana pun. Ukuran 7 di kolom Ukuran Baju berarti 1 x BAJU UK. 7;
 *  - satu kolom untuk setiap barang lain (tas, alat tulis, ...), isinya jumlah per siswa.
 * Order tiap sekolah dihitung dari siswanya, dan siswanya disimpan sebagai Data Siswa order
 * (tampil di halaman order dan cetakan surat jalan).
 *
 * Alurnya dua langkah: periksa() membaca dan memvalidasi seluruh file tanpa menyimpan apa pun
 * (pratinjau), lalu simpan() menyimpan hasil periksa yang bebas kesalahan dalam SATU transaksi:
 * gagal di tengah jalan berarti tidak ada yang tersimpan.
 *
 * Semua data mengikuti user yang login: proyek aktif (global scope model) dan penyedia
 * (penyaring dari controller, sama seperti halaman index).
 */
class ImportOrderSekolah
{
    public const SHEET_DATA = 'Data Siswa';

    public const SHEET_PETUNJUK = 'Petunjuk';

    public const AWALAN_REFERENSI = 'Referensi ';

    public const MAKS_BARIS = 50000;

    /** Batas jumlah satu barang untuk satu siswa. */
    public const MAKS_QTY_SISWA = 100;

    /** Kolom tetap: kunci => judul yang dikenali (judul pertama dipakai di template). */
    public const KOLOM = [
        'no' => ['No', 'No.', 'Nomor'],
        'nama_sekolah' => ['Nama Sekolah', 'Sekolah'],
        'kode_sekolah' => ['Kode Sekolah', 'NPSN'],
        'nama' => ['Nama Siswa', 'Nama'],
        'jenis_kelamin' => ['L/P', 'Jenis Kelamin', 'JK'],
        'l' => ['L', 'Laki-laki'],
        'p' => ['P', 'Perempuan'],
        'kelas' => ['Kelas', 'Tingkat Kelas'],
        'nisn' => ['NISN'],
        'abaikan' => ['Status', 'Cek', 'Cek Manual', 'Keterangan', 'Catatan'],
    ];

    public const SHEET_ORDER = 'Order Sekolah';

    /** Format per sekolah (tanpa data siswa): kolom tetap yang dikenali. */
    public const KOLOM_SEKOLAH = [
        'no' => ['No', 'No.', 'Nomor'],
        'nama_sekolah' => ['Nama Sekolah', 'Sekolah'],
        'kode_sekolah' => ['Kode Sekolah', 'NPSN'],
        'l' => ['Siswa L', 'L', 'Jumlah L', 'Laki-laki', 'Pria', 'Siswa Laki-laki'],
        'p' => ['Siswa P', 'P', 'Jumlah P', 'Perempuan', 'Wanita', 'Siswa Perempuan'],
        // Total siswa, untuk sekolah yang tidak punya rincian L/P (misalnya order meja kursi).
        'jumlah_siswa' => ['Jumlah Siswa', 'Jumlah Peserta', 'Total Siswa', 'Peserta'],
        // Kolom Rekap Barang / Ringkasan / CPCL yang tidak dipakai saat import.
        'abaikan' => ['Nomor Order', 'Data Siswa', 'Total', 'Status', 'Cek', 'Cek Manual', 'Keterangan', 'Catatan',
            'Kecamatan', 'Zona', 'Area', 'Jenjang', 'Alamat', 'Desa/Kelurahan'],
    ];

    /** Jenis ukuran => kolom ukuran di customer_order_siswas (Data Siswa di order dan surat jalan). */
    private const KOLOM_PIVOT_UKURAN = ['baju' => 'ukuran_baju', 'celana' => 'ukuran_celana', 'rok' => 'ukuran_rok', 'sepatu' => 'ukuran_sepatu'];

    /** Awal nama barang => tanda di customer_order_siswas. */
    private const BENDERA = ['tas' => 'is_tas', 'sabuk' => 'is_sabuk', 'jilbab' => 'is_jilbab', 'kerudung' => 'is_jilbab',
        'topi' => 'is_topi', 'kaos kaki' => 'is_kaos_kaki', 'dasi' => 'is_dasi'];

    /** Jenis ukuran yang hanya untuk satu jenis kelamin bila gender barangnya belum diisi. */
    private const GENDER_JENIS = ['celana' => 'L', 'rok' => 'P'];

    private ?Collection $barang = null;

    private ?Collection $sekolah = null;

    private ?array $kolom = null;

    /** Mode cocokkan (CocokkanOrderSekolah): sekolah yang sudah punya order dan ukuran di luar master tidak ditolak. */
    private bool $cocokkan = false;

    private array $hasil = [];

    /** customer id => jumlah baris siswa di file, termasuk baris yang salah. */
    private array $barisPerSekolah = [];

    public function __construct(
        private ?User $user = null,
        private ?Closure $saringPenyedia = null,
    ) {
    }

    /** Baca file untuk dibandingkan dengan order yang sudah tersimpan, bukan untuk diimport. */
    public function untukPencocokan(): static
    {
        $this->cocokkan = true;

        return $this;
    }

    // ------------------------------------------------------------------ master data

    /** Barang milik proyek (dan penyedia) user, urut kategori lalu nama. */
    public function barang(): Collection
    {
        if ($this->barang !== null) {
            return $this->barang;
        }

        // Tanpa join: penyaring penyedia dari controller memakai kolom penyedia_id tanpa nama tabel.
        $barang = $this->lingkup(Barang::query())
            ->get(['id', 'kode_barang', 'nama_barang', 'satuan', 'harga', 'gender', 'kategori_barang_id']);
        $kategori = DB::table('kategori_barangs')->whereIn('id', $barang->pluck('kategori_barang_id')->filter()->unique())
            ->pluck('nama_kategori_barang', 'id');

        return $this->barang = $barang
            ->each(fn ($b) => $b->setAttribute('kategori', $kategori[$b->kategori_barang_id] ?? null))
            ->sort(fn ($a, $b) => strnatcasecmp((string) $a->kategori, (string) $b->kategori)
                ?: strnatcasecmp((string) $a->nama_barang, (string) $b->nama_barang))
            ->values();
    }

    /** Sekolah (customer) milik proyek (dan penyedia) user, urut nama. */
    public function sekolah(): Collection
    {
        return $this->sekolah ??= $this->lingkup(Customer::query())
            ->with('kecamatan:id,nama_kecamatan')
            ->orderBy('nama_customer')
            ->get(['id', 'kode_customer', 'npsn', 'nama_customer', 'kecamatan_id', 'kode_zona', 'jumlah_siswa']);
    }

    /**
     * Kolom barang di template, dibangun dari master barang:
     *  - ukuran: jenis => [judul, alias, ukuran => [UKURAN => barang id | null bila ganda], gender L/P/null, pivot]
     *  - qty: barang id => [judul, alias, bendera]
     *
     * @return array{ukuran: array<string, array>, qty: array<int, array>}
     */
    public function kolomBarang(): array
    {
        if ($this->kolom !== null) {
            return $this->kolom;
        }

        $ukuran = [];
        $qty = [];
        foreach ($this->barang() as $b) {
            $nama = ImportMaster::kunci((string) $b->nama_barang);
            if (preg_match('/^(.+?)\s+(?:uk|ukuran|size)\s+([a-z0-9]+)$/', $nama, $m)) {
                $jenis = $m[1];
                $u = self::ukuran($m[2]);
                $ukuran[$jenis] ??= ['judul' => 'Ukuran ' . ucwords($jenis), 'alias' => [$jenis, 'ukuran ' . $jenis, 'uk ' . $jenis, 'size ' . $jenis, $jenis . ' uk', $jenis . ' ukuran', $jenis . ' size'],
                    'ukuran' => [], 'gender' => [], 'pivot' => self::KOLOM_PIVOT_UKURAN[$jenis] ?? null];
                $ukuran[$jenis]['ukuran'][$u] = array_key_exists($u, $ukuran[$jenis]['ukuran']) ? null : (int) $b->id;
                $ukuran[$jenis]['gender'][] = match (mb_strtolower((string) $b->gender)) {
                    'pria', 'l', 'laki-laki' => 'L',
                    'wanita', 'p', 'perempuan' => 'P',
                    default => null,
                };

                continue;
            }

            $qty[(int) $b->id] = ['nama' => trim((string) $b->nama_barang), 'kode' => trim((string) $b->kode_barang), 'bendera' => $this->bendera($nama)];
        }

        foreach ($ukuran as $jenis => &$u) {
            uksort($u['ukuran'], 'strnatcasecmp');
            $gender = array_unique($u['gender']);
            $u['gender'] = count($gender) === 1 && $gender[0] !== null ? $gender[0] : (self::GENDER_JENIS[$jenis] ?? null);
        }
        unset($u);

        // Judul kolom = nama barang; nama yang dipakai lebih dari satu barang diberi kode.
        $perNama = [];
        foreach ($qty as $id => $q) {
            $perNama[ImportMaster::kunci($q['nama'])][] = $id;
        }
        foreach ($qty as $id => &$q) {
            $ganda = count($perNama[ImportMaster::kunci($q['nama'])]) > 1;
            $q['judul'] = $ganda ? $q['nama'] . ' [' . ($q['kode'] ?: 'ID:' . $id) . ']' : $q['nama'];
            $q['alias'] = array_values(array_filter([$ganda ? null : $q['nama'], $q['kode'] ?: null, $q['nama'] . ' [' . ($q['kode'] ?: 'ID:' . $id) . ']']));
        }
        unset($q);

        return $this->kolom = ['ukuran' => $ukuran, 'qty' => $qty];
    }

    /**
     * Kolom barang format per sekolah, urutan template: satu kolom per ukuran ("Baju 7", sama
     * dengan Rekap Barang dan sheet Ringkasan), lalu barang lain.
     *
     * @return list<array{judul: string, id: ?int, alias: list<string>, jenis: ?string}> id null = ukuran ganda di master
     */
    public function kolomBarangPerSekolah(): array
    {
        $kolom = $this->kolomBarang();
        $barang = $this->barang()->keyBy('id');
        $hasil = [];
        foreach ($kolom['ukuran'] as $jenis => $u) {
            foreach ($u['ukuran'] as $ukuran => $id) {
                $alias = [$jenis . ' uk ' . $ukuran, $jenis . ' ukuran ' . $ukuran, $jenis . ' size ' . $ukuran];
                if ($id) {
                    $alias[] = $barang[$id]->nama_barang;
                    if (filled($barang[$id]->kode_barang)) {
                        $alias[] = $barang[$id]->kode_barang;
                    }
                }
                $hasil[] = ['judul' => ucfirst($jenis) . ' ' . $ukuran, 'id' => $id, 'alias' => $alias, 'jenis' => $jenis];
            }
        }
        foreach ($kolom['qty'] as $id => $q) {
            $hasil[] = ['judul' => $q['judul'], 'id' => $id, 'alias' => $q['alias'], 'jenis' => null];
        }

        return $hasil;
    }

    /** Judul kolom template sheet Data Siswa: [judul, jenis (wajib|opsional|ukuran|qty), keterangan]. */
    public function judulTemplate(): array
    {
        $kolom = $this->kolomBarang();
        $barang = $this->barang()->keyBy('id');
        $judul = [
            ['No', 'opsional', 'Nomor urut, tidak disimpan.'],
            ['Nama Sekolah', 'wajib', 'Pilih dari daftar (sheet Referensi Sekolah).'],
            ['Nama Siswa', 'wajib', 'Nama lengkap siswa.'],
            ['L/P', 'wajib', 'L = laki-laki, P = perempuan.'],
        ];
        foreach ($kolom['ukuran'] as $jenis => $u) {
            $judul[] = [$u['judul'], 'ukuran', 'Ukuran ' . $jenis . ' siswa ini, pilih dari daftar: ' . implode(', ', array_keys($u['ukuran']))
                . '. Kosongkan bila tidak memesan.' . ($u['gender'] ? ' Biasanya hanya untuk siswa ' . $u['gender'] . '.' : '')];
        }
        foreach ($kolom['qty'] as $id => $q) {
            $judul[] = [$q['judul'], 'qty', 'Jumlah ' . $q['nama'] . ' untuk siswa ini (biasanya 1). Kosong = 0. Satuan: ' . ($barang[$id]->satuan ?: '-') . '.'];
        }

        return $judul;
    }

    // ------------------------------------------------------------------ periksa (pratinjau)

    /**
     * Baca dan validasi seluruh file tanpa menyimpan apa pun.
     *
     * @return array{kesalahan: list<array>, peringatan: list<array>, dilewati: list<array>, order: list<array>,
     *     barang: array<int, array>, jenis_ukuran: array<string, string>, jumlah: array<string, int>, sidik: string}
     */
    public function periksa(string $path): array
    {
        $this->barisPerSekolah = [];
        $this->hasil = ['format' => 'siswa', 'kesalahan' => [], 'peringatan' => [], 'dilewati' => [], 'order' => [], 'barang' => [],
            'jenis_ukuran' => array_map(fn ($u) => $u['judul'], $this->kolomBarang()['ukuran']), 'jumlah' => [], 'sidik' => ''];

        if (! ProyekAktif::idUntukDataBaru()) {
            $this->salah(null, '-', 'Tidak ada proyek aktif. Pilih proyek di navbar dulu.');

            return $this->selesai();
        }

        $sheet = $this->bacaFile($path);
        if ($sheet === null) {
            return $this->selesai();
        }

        $siswa = $this->bacaSiswa($sheet);
        $this->susunOrder($siswa);

        return $this->selesai();
    }

    /** @return array<int, array>|null nomor baris Excel => sel (indeks kolom mulai 0) */
    private function bacaFile(string $path): ?array
    {
        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $book = $reader->load($path);
        } catch (Throwable) {
            $this->salah(null, '-', 'File tidak bisa dibaca. Pastikan file Excel (.xlsx/.xls) atau CSV dan tidak rusak.');

            return null;
        }

        // Sheet "Data Siswa"; bila tidak ada, sheet pertama yang bukan Petunjuk/Referensi.
        $dipilih = null;
        foreach ($book->getWorksheetIterator() as $ws) {
            $judul = trim($ws->getTitle());
            if (ImportMaster::kunci($judul) === ImportMaster::kunci(self::SHEET_PETUNJUK) || str_starts_with($judul, self::AWALAN_REFERENSI)) {
                continue;
            }
            if (in_array(ImportMaster::kunci($judul), ['data siswa', 'siswa', 'order sekolah', 'order', 'data order'], true)) {
                $dipilih = $ws;
                break;
            }
            $dipilih ??= $ws;
        }

        if ($dipilih === null) {
            $book->disconnectWorksheets();
            $this->salah(null, '-', 'Sheet "' . self::SHEET_DATA . '" tidak ditemukan. Gunakan template Import Order Sekolah.');

            return null;
        }

        try {
            $baris = $this->isiSheet($dipilih);
        } catch (Throwable $e) {
            $this->salah(null, '-', 'Isi sheet tidak bisa dihitung (rumus rusak atau mengacu ke file lain): ' . $e->getMessage());
            $baris = null;
        }
        $book->disconnectWorksheets();

        return $baris;
    }

    /** @return array<int, array> */
    private function isiSheet(Worksheet $ws): array
    {
        $baris = [];
        foreach ($ws->toArray(null, true, false, false) as $i => $sel) {
            $baris[$i + 1] = (array) $sel;
        }

        return $baris;
    }

    /**
     * Peta judul kolom: kunci judul => target. Target: kolom tetap (string), "ukuran:<jenis>", atau
     * "qty:<barang id>". Judul yang dipakai dua target berbeda tidak dikenali (null).
     */
    private function petaJudul(): array
    {
        $peta = [];
        $tambah = function (string $judul, string $target) use (&$peta) {
            $k = ImportMaster::kunci($judul);
            if ($k === '') {
                return;
            }
            $peta[$k] = array_key_exists($k, $peta) && $peta[$k] !== $target ? null : $target;
        };

        foreach (self::KOLOM as $kunci => $judul) {
            foreach ($judul as $j) {
                $tambah($j, $kunci);
            }
        }
        $kolom = $this->kolomBarang();
        foreach ($kolom['ukuran'] as $jenis => $u) {
            foreach ([$u['judul'], ...$u['alias']] as $j) {
                $tambah($j, 'ukuran:' . $jenis);
            }
        }
        foreach ($kolom['qty'] as $id => $q) {
            foreach ([$q['judul'], ...$q['alias']] as $j) {
                $tambah($j, 'qty:' . $id);
            }
        }

        return $peta;
    }

    /** @return array<int, list<array>> customer id => siswa */
    private function bacaSiswa(array $baris): array
    {
        $peta = $this->petaJudul();
        $kolom = $this->kolomBarang();

        // Baris judul: 10 baris teratas yang memuat Nama Siswa dan Nama/Kode Sekolah.
        $barisJudul = null;
        $target = [];
        foreach (array_slice($baris, 0, 10, true) as $nomor => $sel) {
            $calon = [];
            foreach ($sel as $i => $teks) {
                $teks = ImportMaster::teks($teks);
                if ($teks !== null) {
                    $calon[$i] = [$teks, $peta[ImportMaster::kunci($teks)] ?? null];
                }
            }
            $dikenal = array_column($calon, 1);
            if (in_array('nama', $dikenal, true) && (in_array('nama_sekolah', $dikenal, true) || in_array('kode_sekolah', $dikenal, true))) {
                $barisJudul = $nomor;
                $target = $calon;
                break;
            }
        }
        if ($barisJudul === null) {
            // Tanpa kolom Nama Siswa: mungkin format per sekolah (satu baris per sekolah, qty per barang).
            if (! $this->bacaPerSekolah($baris)) {
                $this->salah(null, '-', 'Baris judul tidak ditemukan. Di 10 baris teratas harus ada kolom "Nama Sekolah" dan "Nama Siswa" '
                    . '(format per siswa), atau "Nama Sekolah" dan kolom barang seperti "Baju 7" (format per sekolah).');
            }

            return [];
        }

        $kolomTetap = [];
        $kolomUkuran = [];
        $kolomQty = [];
        $tidakDikenal = [];
        $diabaikan = [];
        $dipakai = [];
        foreach ($target as $i => [$teks, $t]) {
            if ($t === null) {
                $tidakDikenal[] = '"' . $teks . '"';

                continue;
            }
            if ($t === 'abaikan') {
                $diabaikan[] = $teks;

                continue;
            }
            if (isset($dipakai[$t])) {
                $this->salah($barisJudul, $teks, 'Kolom ini sama dengan kolom "' . $dipakai[$t] . '". Hapus salah satunya.');

                continue;
            }
            $dipakai[$t] = $teks;
            if (str_starts_with($t, 'ukuran:')) {
                $kolomUkuran[$i] = substr($t, 7);
            } elseif (str_starts_with($t, 'qty:')) {
                $kolomQty[$i] = (int) substr($t, 4);
            } else {
                $kolomTetap[$i] = $t;
            }
        }

        if ($tidakDikenal) {
            $this->salah($barisJudul, '-', 'Kolom tidak dikenali: ' . implode(', ', $tidakDikenal) . '. Judul kolom harus sama dengan template terbaru '
                . '(download ulang template bila master barang berubah).');
        }
        if ($diabaikan) {
            $this->catat('peringatan', $barisJudul, '-', 'Kolom diabaikan: ' . implode(', ', $diabaikan) . '.');
        }
        $punya = array_flip($kolomTetap);
        if (! isset($punya['jenis_kelamin']) && ! (isset($punya['l']) && isset($punya['p']))) {
            $this->salah($barisJudul, '-', 'Kolom "L/P" tidak ditemukan.');
        }
        if (! $kolomUkuran && ! $kolomQty) {
            $this->salah($barisJudul, '-', 'Tidak ada kolom barang (ukuran atau jumlah). Gunakan template terbaru.');
        }
        if ($this->hasil['kesalahan']) {
            return [];
        }

        $siswa = [];
        $jumlahBaris = 0;
        $ukuranAsing = [];
        foreach ($baris as $nomor => $sel) {
            if ($nomor <= $barisJudul) {
                continue;
            }

            $d = [];
            foreach ($kolomTetap as $i => $kunci) {
                $d[$kunci] = ImportMaster::teks($sel[$i] ?? null);
            }
            $ukuranMentah = [];
            foreach ($kolomUkuran as $i => $jenis) {
                $ukuranMentah[$jenis] = self::ukuran($sel[$i] ?? null);
            }
            $qtyMentah = [];
            foreach ($kolomQty as $i => $id) {
                $qtyMentah[$id] = $sel[$i] ?? null;
            }
            $isiQty = array_filter($qtyMentah, fn ($v) => ImportMaster::teks($v) !== null);
            // Nomor urut dan centang L/P berisi 0 saja tidak membuat baris dianggap terisi.
            $isiTetap = array_filter(array_diff_key($d, ['no' => 1]), fn ($v, $k) => $v !== null
                && ! (in_array($k, ['l', 'p'], true) && self::centang($v) === false), ARRAY_FILTER_USE_BOTH);
            if (! $isiTetap && ! array_filter($ukuranMentah) && ! $isiQty) {
                continue; // baris kosong
            }

            $label = trim(($d['nama'] ?? '-') . ' / ' . ($d['nama_sekolah'] ?? $d['kode_sekolah'] ?? '-'));
            foreach (['nama_sekolah', 'nama'] as $k) {
                if (in_array(ImportMaster::kunci((string) ($d[$k] ?? '')), ['total', 'jumlah', 'grand total'], true)) {
                    $this->catat('dilewati', $nomor, $label, 'Baris total dilewati.');

                    continue 2;
                }
            }
            if (++$jumlahBaris > self::MAKS_BARIS) {
                $this->salah($nomor, $label, 'Maksimal ' . self::MAKS_BARIS . ' siswa per file. Pecah file menjadi beberapa bagian.');

                break;
            }

            $sah = true;
            [$customer, $pesan] = $this->cariSekolah($d['nama_sekolah'] ?? null, $d['kode_sekolah'] ?? null);
            if ($customer === null) {
                $this->salah($nomor, $label, $pesan);
                $sah = false;
            } else {
                $this->barisPerSekolah[$customer->id] = ($this->barisPerSekolah[$customer->id] ?? 0) + 1;
            }
            if (($d['nama'] ?? null) === null) {
                $this->salah($nomor, $label, 'Nama Siswa wajib diisi.');
                $sah = false;
            } elseif (mb_strlen($d['nama']) > 255) {
                $this->salah($nomor, $label, 'Nama Siswa maksimal 255 karakter.');
                $sah = false;
            }

            $jk = $this->jenisKelaminBaris($d);
            if ($jk === null) {
                $this->salah($nomor, $label, 'L/P tidak dikenali' . (($d['jenis_kelamin'] ?? null) !== null ? ' ("' . $d['jenis_kelamin'] . '")' : '') . '. Isi L atau P.');
                $sah = false;
            }
            foreach (['kelas' => 50, 'nisn' => 30] as $k => $maks) {
                if (mb_strlen((string) ($d[$k] ?? '')) > $maks) {
                    $this->salah($nomor, $label, ucfirst($k) . ' maksimal ' . $maks . ' karakter.');
                    $sah = false;
                }
            }

            $ukuran = [];
            $ukuranLain = [];
            foreach ($ukuranMentah as $jenis => $u) {
                if ($u === null) {
                    continue;
                }
                $barangId = $kolom['ukuran'][$jenis]['ukuran'][$u] ?? false;
                if ($this->cocokkan && ! $barangId) {
                    // Mode cocokkan: ukuran di luar master tetap dibaca supaya bisa dibandingkan
                    // dengan ukuran yang tersimpan di sistem.
                    $ukuranLain[$jenis] = $u;
                } elseif ($barangId === false) {
                    // Dikumpulkan per sekolah supaya satu ukuran salah tidak jadi puluhan baris pesan.
                    $ukuranAsing[($customer?->nama_customer ?? $label) . '|' . $jenis . '|' . $u][] = $nomor;
                    $sah = false;
                } elseif ($barangId === null) {
                    $this->salah($nomor, $label, $kolom['ukuran'][$jenis]['judul'] . ' ' . $u . ' cocok ke lebih dari satu barang di master. Rapikan master barangnya.');
                    $sah = false;
                } else {
                    $ukuran[$jenis] = $u;
                }
            }

            $qty = [];
            foreach ($qtyMentah as $id => $mentah) {
                [$n, $pesan] = self::bilangan($mentah);
                if ($pesan === null && $n > self::MAKS_QTY_SISWA) {
                    $pesan = 'terlalu besar untuk satu siswa (' . $n . ').';
                }
                if ($pesan !== null) {
                    $this->salah($nomor, $label, 'Jumlah ' . $kolom['qty'][$id]['judul'] . ' ' . $pesan);
                    $sah = false;
                } elseif ($n > 0) {
                    $qty[$id] = $n;
                }
            }

            if (! $sah) {
                continue;
            }
            foreach ($ukuran as $jenis => $u) {
                $g = $kolom['ukuran'][$jenis]['gender'];
                if ($g !== null && $g !== $jk) {
                    $this->catat('peringatan', $nomor, $label, 'Siswa ' . ($jk === 'L' ? 'laki-laki' : 'perempuan') . ' punya ' . mb_strtolower($kolom['ukuran'][$jenis]['judul']) . ' ' . $u . '.');
                }
            }
            if (! $ukuran && ! $ukuranLain && ! $qty) {
                $this->catat('peringatan', $nomor, $label, 'Siswa ini tidak memesan barang apa pun (semua kolom barang kosong).');
            }

            $siswa[$customer->id][] = [
                'baris' => $nomor,
                'nama' => $d['nama'],
                'jenis_kelamin' => $jk,
                'kelas' => $d['kelas'] ?? null,
                'nisn' => $d['nisn'] ?? null,
                'ukuran' => $ukuran,
                // Hanya terisi di mode cocokkan: ukuran yang tidak ada di master barang.
                'ukuran_lain' => $ukuranLain,
                'qty' => $qty,
            ];
        }

        foreach ($ukuranAsing as $kunci => $daftarBaris) {
            [$sekolah, $jenis, $u] = explode('|', $kunci);
            $this->salah($daftarBaris[0], $sekolah, $kolom['ukuran'][$jenis]['judul'] . ' "' . $u . '" tidak ada di master barang ('
                . count($daftarBaris) . ' siswa, baris ' . implode(', ', $daftarBaris) . '). Ukuran yang ada: '
                . implode(', ', array_keys($kolom['ukuran'][$jenis]['ukuran'])) . '.');
        }

        return $siswa;
    }

    /**
     * Format per sekolah (tanpa data siswa): satu baris per sekolah berisi Siswa L, Siswa P, lalu
     * qty tiap barang ("Baju 7", "TAS SEKOLAH", ...). Kolomnya sama dengan Rekap Barang dan sheet
     * Ringkasan. Mengembalikan false bila judulnya bukan format ini.
     */
    private function bacaPerSekolah(array $baris): bool
    {
        $peta = [];
        $tambah = function (string $judul, string $target) use (&$peta) {
            $k = ImportMaster::kunci($judul);
            if ($k !== '') {
                $peta[$k] = array_key_exists($k, $peta) && $peta[$k] !== $target ? null : $target;
            }
        };
        foreach (self::KOLOM_SEKOLAH as $kunci => $judul) {
            foreach ($judul as $j) {
                $tambah($j, $kunci);
            }
        }
        $jenisBarang = [];
        foreach ($this->kolomBarangPerSekolah() as $k) {
            $target = $k['id'] ? 'qty:' . $k['id'] : 'ganda:' . $k['judul'];
            foreach ([$k['judul'], ...$k['alias']] as $j) {
                $tambah($j, $target);
            }
            if ($k['id'] && $k['jenis']) {
                $jenisBarang[$k['id']] = $k['jenis'];
            }
        }

        $barisJudul = null;
        $target = [];
        foreach (array_slice($baris, 0, 10, true) as $nomor => $sel) {
            $calon = [];
            foreach ($sel as $i => $teks) {
                $teks = ImportMaster::teks($teks);
                if ($teks !== null) {
                    $calon[$i] = [$teks, $peta[ImportMaster::kunci($teks)] ?? null];
                }
            }
            $dikenal = array_column($calon, 1);
            $adaBarang = (bool) array_filter($dikenal, fn ($t) => is_string($t) && (str_starts_with($t, 'qty:') || str_starts_with($t, 'ganda:')));
            if ($adaBarang && (in_array('nama_sekolah', $dikenal, true) || in_array('kode_sekolah', $dikenal, true))) {
                $barisJudul = $nomor;
                $target = $calon;
                break;
            }
        }
        if ($barisJudul === null) {
            return false;
        }
        $this->hasil['format'] = 'sekolah';

        $kolomTetap = [];
        $kolomQty = [];
        $tidakDikenal = [];
        $diabaikan = [];
        $dipakai = [];
        foreach ($target as $i => [$teks, $t]) {
            if ($t === null) {
                $tidakDikenal[] = '"' . $teks . '"';
            } elseif ($t === 'abaikan') {
                $diabaikan[] = $teks;
            } elseif (str_starts_with($t, 'ganda:')) {
                $this->salah($barisJudul, $teks, 'Kolom ' . $teks . ' cocok ke lebih dari satu barang di master. Rapikan master barangnya.');
            } elseif (isset($dipakai[$t])) {
                $this->salah($barisJudul, $teks, 'Kolom ini sama dengan kolom "' . $dipakai[$t] . '". Hapus salah satunya.');
            } else {
                $dipakai[$t] = $teks;
                if (str_starts_with($t, 'qty:')) {
                    $kolomQty[$i] = (int) substr($t, 4);
                } else {
                    $kolomTetap[$i] = $t;
                }
            }
        }
        if ($tidakDikenal) {
            $this->salah($barisJudul, '-', 'Kolom tidak dikenali: ' . implode(', ', $tidakDikenal) . '. Judul kolom harus sama dengan template per sekolah terbaru '
                . '(download ulang template bila master barang berubah).');
        }
        if ($diabaikan) {
            $this->catat('peringatan', $barisJudul, '-', 'Kolom diabaikan: ' . implode(', ', $diabaikan) . '.');
        }
        if ($this->hasil['kesalahan']) {
            return true;
        }

        $kolom = $this->kolomBarang();
        $sah = [];
        $barisSekolah = [];
        $jumlahBaris = 0;
        foreach ($baris as $nomor => $sel) {
            if ($nomor <= $barisJudul) {
                continue;
            }
            $d = [];
            foreach ($kolomTetap as $i => $kunci) {
                $d[$kunci] = ImportMaster::teks($sel[$i] ?? null);
            }
            $qtyMentah = [];
            foreach ($kolomQty as $i => $id) {
                $qtyMentah[$id] = $sel[$i] ?? null;
            }
            $terisi = array_filter(array_diff_key($d, ['no' => 1]), fn ($v) => $v !== null)
                || array_filter($qtyMentah, fn ($v) => ImportMaster::teks($v) !== null);
            if (! $terisi) {
                continue;
            }

            $label = $d['nama_sekolah'] ?? $d['kode_sekolah'] ?? '-';
            if (in_array(ImportMaster::kunci((string) ($d['nama_sekolah'] ?? '')), ['total', 'jumlah', 'grand total'], true)) {
                $this->catat('dilewati', $nomor, $label, 'Baris total dilewati.');

                continue;
            }
            if (++$jumlahBaris > self::MAKS_BARIS) {
                $this->salah($nomor, $label, 'Maksimal ' . self::MAKS_BARIS . ' baris per file.');

                break;
            }

            $benar = true;
            [$customer, $pesan] = $this->cariSekolah($d['nama_sekolah'] ?? null, $d['kode_sekolah'] ?? null);
            if ($customer === null) {
                $this->salah($nomor, $label, $pesan);
                $benar = false;
            } else {
                $label = $customer->nama_customer;
                if (isset($barisSekolah[$customer->id])) {
                    $this->salah($nomor, $label, 'Sekolah ini sudah ada di baris ' . $barisSekolah[$customer->id] . '. Satu sekolah satu baris.');
                    $benar = false;
                }
                $barisSekolah[$customer->id] ??= $nomor;
            }

            $lp = [];
            foreach (['l' => 'Siswa L', 'p' => 'Siswa P', 'jumlah_siswa' => 'Jumlah Siswa'] as $k => $judul) {
                [$n, $pesan] = self::bilangan($d[$k] ?? null);
                if ($pesan !== null) {
                    $this->salah($nomor, $label, $judul . ' ' . $pesan);
                    $benar = false;
                }
                $lp[$k] = $n;
            }

            $qty = [];
            foreach ($qtyMentah as $id => $mentah) {
                [$n, $pesan] = self::bilangan($mentah);
                if ($pesan !== null) {
                    $this->salah($nomor, $label, 'Qty ' . $dipakai['qty:' . $id] . ' ' . $pesan);
                    $benar = false;
                } elseif ($n > 0) {
                    $qty[$id] = $n;
                }
            }
            if ($benar && ! $qty && ! $this->cocokkan) {
                $this->salah($nomor, $label, 'Tidak ada barang yang dipesan untuk sekolah ini.');
                $benar = false;
            }

            if ($benar) {
                $sah[] = [$nomor, $customer, $lp['l'], $lp['p'], $lp['jumlah_siswa'], $qty];
            }
        }

        $sudahAda = $this->orderSudahAda(array_map(fn ($r) => $r[1]->id, $sah));
        foreach ($sah as [$nomor, $customer, $pria, $wanita, $total, $qty]) {
            $label = $customer->nama_customer;
            if (! $this->cocokkan && $sudahAda->has($customer->id)) {
                $this->salah($nomor, $label, 'Sekolah ini sudah punya order (' . $sudahAda[$customer->id]->pluck('nomor')->implode(', ')
                    . '). Hapus barisnya dari file, atau hapus order lamanya dulu bila memang ingin diganti.');

                continue;
            }

            // Jumlah siswa: dari Siswa L + P bila diisi, selain itu dari kolom Jumlah Siswa (total).
            $adaLp = $pria + $wanita > 0;
            $siswa = $adaLp ? $pria + $wanita : $total;
            if ($adaLp && $total > 0 && $total !== $pria + $wanita) {
                $this->catat('peringatan', $nomor, $label, 'Jumlah Siswa (' . $total . ') berbeda dengan Siswa L + Siswa P (' . ($pria + $wanita)
                    . '); yang dipakai L + P.');
            }
            if ($siswa === 0) {
                $this->catat('peringatan', $nomor, $label, 'Jumlah siswa belum diisi (Siswa L/P atau Jumlah Siswa), jadi jumlah siswa order 0.');
            } elseif ((int) $customer->jumlah_siswa > 0 && (int) $customer->jumlah_siswa !== $siswa) {
                $this->catat('peringatan', $nomor, $label, 'Jumlah siswa di file (' . $siswa . ') berbeda dengan jumlah siswa di master sekolah ('
                    . $customer->jumlah_siswa . ').');
            }

            // Barang berukuran biasanya satu per siswa: lebih banyak dari jumlah siswanya patut dicek.
            // Celana/rok hanya bisa dicek bila rincian L/P ada.
            if ($siswa > 0) {
                $perJenis = [];
                foreach ($qty as $id => $n) {
                    if (isset($jenisBarang[$id])) {
                        $perJenis[$jenisBarang[$id]] = ($perJenis[$jenisBarang[$id]] ?? 0) + $n;
                    }
                }
                foreach ($perJenis as $jenis => $n) {
                    $gender = $kolom['ukuran'][$jenis]['gender'];
                    if ($gender && ! $adaLp) {
                        continue;
                    }
                    $batas = $gender === 'L' ? $pria : ($gender === 'P' ? $wanita : $siswa);
                    if ($n > $batas) {
                        $this->catat('peringatan', $nomor, $label, 'Qty ' . mb_strtolower($kolom['ukuran'][$jenis]['judul']) . ' (' . $n . ') lebih banyak dari jumlah siswa'
                            . ($gender ? ' ' . $gender : '') . ' (' . $batas . ').');
                    }
                }
            }

            $this->tambahOrder($nomor, $customer, $pria, $wanita, $qty, [], $siswa);
        }

        return true;
    }

    /** Gabungkan siswa per sekolah menjadi order dan periksa kewajarannya. */
    private function susunOrder(array $siswa): void
    {
        if (! $siswa) {
            return;
        }

        $kolom = $this->kolomBarang();
        $sekolah = $this->sekolah()->keyBy('id');
        $sudahAda = $this->orderSudahAda(array_keys($siswa));

        uasort($siswa, fn ($a, $b) => $a[0]['baris'] <=> $b[0]['baris']);
        foreach ($siswa as $customerId => $daftar) {
            $s = $sekolah[$customerId];
            $label = $s->nama_customer;
            $barisAwal = $daftar[0]['baris'];
            $sah = true;

            // Mode cocokkan justru membandingkan dengan order yang sudah ada.
            if (! $this->cocokkan && $sudahAda->has($customerId)) {
                $this->salah($barisAwal, $label, 'Sekolah ini sudah punya order (' . $sudahAda[$customerId]->pluck('nomor')->implode(', ')
                    . '). Hapus siswanya dari file, atau hapus order lamanya dulu bila memang ingin diganti.');
                $sah = false;
            }

            $qty = [];
            foreach ($daftar as $sis) {
                foreach ($sis['ukuran'] as $jenis => $u) {
                    $id = $kolom['ukuran'][$jenis]['ukuran'][$u];
                    $qty[$id] = ($qty[$id] ?? 0) + 1;
                }
                foreach ($sis['qty'] as $id => $n) {
                    $qty[$id] = ($qty[$id] ?? 0) + $n;
                }
            }
            if (! $qty && ! $this->cocokkan) {
                $this->salah($barisAwal, $label, 'Tidak ada barang yang dipesan untuk sekolah ini.');
                $sah = false;
            }

            $this->periksaUkuranKosong($daftar, $label);
            $this->periksaNamaGanda($daftar, $label);

            $pria = count(array_filter($daftar, fn ($x) => $x['jenis_kelamin'] === 'L'));
            $wanita = count($daftar) - $pria;
            $diFile = $this->barisPerSekolah[$customerId] ?? count($daftar);
            if ((int) $s->jumlah_siswa > 0 && (int) $s->jumlah_siswa !== $diFile) {
                $this->catat('peringatan', $barisAwal, $label, 'Jumlah siswa di file (' . $diFile . ') berbeda dengan jumlah siswa di master sekolah ('
                    . $s->jumlah_siswa . ').');
            }

            if (! $sah) {
                continue;
            }

            $this->tambahOrder($barisAwal, $s, $pria, $wanita, $qty, $daftar);
        }
    }

    /** Order yang sudah ada per sekolah (semua penyedia di proyek ini): customer id => order. */
    private function orderSudahAda(array $customerIds)
    {
        return CustomerOrder::query()->withoutGlobalScope('penyedia_scope')
            ->whereIn('customer_id', $customerIds ?: [0])->orderBy('id')->get(['customer_id', 'nomor'])->groupBy('customer_id');
    }

    /** Catat satu order hasil pemeriksaan beserta total per barangnya. */
    private function tambahOrder(int $baris, object $sekolah, int $pria, int $wanita, array $qty, array $siswa, ?int $jumlahSiswa = null): void
    {
        $barang = $this->barang()->keyBy('id');
        ksort($qty);
        $this->hasil['order'][] = [
            'baris' => $baris,
            'customer_id' => (int) $sekolah->id,
            'nama_sekolah' => $sekolah->nama_customer,
            'jumlah_pria' => $pria,
            'jumlah_wanita' => $wanita,
            // Total siswa: L + P, atau kolom Jumlah Siswa bila rincian L/P tidak ada (format per sekolah).
            'jumlah_siswa' => $jumlahSiswa ?? $pria + $wanita,
            'barang' => $qty,
            'siswa' => $siswa,
            'total_qty' => array_sum($qty),
        ];

        foreach ($qty as $id => $n) {
            $b = $barang[$id];
            $this->hasil['barang'][$id] ??= ['kode' => $b->kode_barang, 'nama' => $b->nama_barang, 'satuan' => $b->satuan,
                'kategori' => $b->kategori, 'total' => 0];
            $this->hasil['barang'][$id]['total'] += $n;
        }
    }

    /** Siswa yang tidak punya ukuran untuk jenis yang dipesan teman sekolahnya (sesuai jenis kelamin). */
    private function periksaUkuranKosong(array $daftar, string $sekolah): void
    {
        // Siswa yang sama sekali tidak memesan sudah diperingatkan sendiri.
        $daftar = array_filter($daftar, fn ($s) => $s['ukuran'] || $s['ukuran_lain'] || $s['qty']);
        foreach ($this->kolomBarang()['ukuran'] as $jenis => $u) {
            $wajar = array_filter($daftar, fn ($s) => $u['gender'] === null || $u['gender'] === $s['jenis_kelamin']);
            $tanpa = array_filter($wajar, fn ($s) => ! isset($s['ukuran'][$jenis]) && ! isset($s['ukuran_lain'][$jenis]));
            // Sekolah yang sama sekali tidak memesan jenis ini dianggap memang tidak memesan.
            if (! $tanpa || count($tanpa) === count($wajar)) {
                continue;
            }
            $this->catat('peringatan', reset($tanpa)['baris'], $sekolah, count($tanpa) . ' siswa tanpa ' . mb_strtolower($u['judul']) . ': '
                . implode(', ', array_map(fn ($s) => $s['nama'] . ' (baris ' . $s['baris'] . ')', $tanpa)) . '.');
        }
    }

    private function periksaNamaGanda(array $daftar, string $sekolah): void
    {
        $perNama = [];
        foreach ($daftar as $s) {
            $perNama[ImportMaster::kunci($s['nama'])][] = $s;
        }

        foreach ($perNama as $sama) {
            if (count($sama) < 2) {
                continue;
            }
            $isi = array_map(fn ($s) => array_diff_key($s, ['baris' => 1, 'nama' => 1]), $sama);
            $identik = count(array_unique(array_map('serialize', $isi))) === 1;
            $this->catat('peringatan', $sama[0]['baris'], $sekolah, 'Nama siswa sama: ' . $sama[0]['nama'] . ' (baris '
                . implode(', ', array_column($sama, 'baris')) . ')'
                . ($identik ? ', jenis kelamin dan ukurannya juga sama persis. Pastikan bukan data ganda.' : '. Pastikan bukan data ganda.'));
        }
    }

    private function selesai(): array
    {
        $order = $this->hasil['order'];
        $this->hasil['jumlah'] = [
            'order' => count($order),
            'siswa' => array_sum(array_map(fn ($o) => count($o['siswa']), $order)),
            'qty' => array_sum(array_column($order, 'total_qty')),
            'kesalahan' => count($this->hasil['kesalahan']),
            'peringatan' => count($this->hasil['peringatan']),
            'dilewati' => count($this->hasil['dilewati']),
        ];
        uasort($this->hasil['barang'], fn ($a, $b) => strnatcasecmp((string) $a['kategori'], (string) $b['kategori'])
            ?: strnatcasecmp((string) $a['nama'], (string) $b['nama']));
        usort($this->hasil['kesalahan'], fn ($a, $b) => ($a['baris'] ?? 0) <=> ($b['baris'] ?? 0));

        $this->hasil['sidik'] = hash('sha256', json_encode([ProyekAktif::idUntukDataBaru(), $this->user?->id,
            array_map(fn ($o) => array_diff_key($o, ['nama_sekolah' => 1]), $order)], JSON_THROW_ON_ERROR));

        return $this->hasil;
    }

    // ------------------------------------------------------------------ simpan

    /**
     * Simpan hasil periksa() dalam satu transaksi. Error apa pun membatalkan semuanya.
     *
     * @return array{order: int, siswa: int, qty: int, nomor_awal: ?string, nomor_akhir: ?string}
     */
    public function simpan(array $hasil): array
    {
        if ($hasil['kesalahan']) {
            throw new RuntimeException('Masih ada ' . count($hasil['kesalahan']) . ' kesalahan di file. Perbaiki dulu lalu periksa ulang.');
        }
        if (! $hasil['order']) {
            throw new RuntimeException('Tidak ada order yang bisa dibuat dari file ini.');
        }
        if (! ProyekAktif::idUntukDataBaru()) {
            throw new RuntimeException('Tidak ada proyek aktif. Pilih proyek di navbar dulu.');
        }

        $barang = $this->barang()->keyBy('id');
        $kolom = $this->kolomBarang();
        $penyediaId = $this->user?->penyedia_id ?: null;
        $tanggal = now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->toDateString();

        return DB::transaction(function () use ($hasil, $barang, $kolom, $penyediaId, $tanggal) {
            // Kunci ulang: order sekolah ini tidak boleh dibuat proses lain sejak pratinjau.
            $bentrok = CustomerOrder::query()->withoutGlobalScope('penyedia_scope')
                ->whereIn('customer_id', array_column($hasil['order'], 'customer_id'))->lockForUpdate()->pluck('nomor');
            if ($bentrok->isNotEmpty()) {
                throw new RuntimeException('Sementara itu sudah ada order untuk sekolah di file ini (' . $bentrok->take(5)->implode(', ') . '). Periksa ulang file.');
            }

            $nomorBerikut = $this->penomoran();
            $jumlah = ['order' => 0, 'siswa' => 0, 'qty' => 0, 'nomor_awal' => null, 'nomor_akhir' => null];

            foreach ($hasil['order'] as $o) {
                $co = CustomerOrder::query()->create([
                    'penyedia_id' => $penyediaId,
                    'nomor' => $nomorBerikut(),
                    'tanggal' => $tanggal,
                    'customer_id' => $o['customer_id'],
                    'nama_customer' => $o['nama_sekolah'],
                    'jumlah_pria' => $o['jumlah_pria'],
                    'jumlah_wanita' => $o['jumlah_wanita'],
                    'jumlah_siswa' => $o['jumlah_siswa'] ?? $o['jumlah_pria'] + $o['jumlah_wanita'],
                ]);

                foreach ($o['barang'] as $barangId => $qty) {
                    $b = $barang[$barangId] ?? throw new RuntimeException('Barang #' . $barangId . ' sudah tidak ada. Periksa ulang file.');
                    $co->barangs()->create([
                        'barang_id' => $barangId,
                        'barang_varian_id' => null,
                        'qty' => $qty,
                        'satuan' => $b->satuan,
                        'harga' => (int) ($b->harga ?? 0),
                        'parent_id' => null,
                    ]);
                }
                $co->forceFill(['jumlah_qty' => $o['total_qty']])->save();

                $this->simpanSiswa($co, $o['siswa'], $penyediaId, $kolom);

                $jumlah['order']++;
                $jumlah['siswa'] += count($o['siswa']);
                $jumlah['qty'] += $o['total_qty'];
                $jumlah['nomor_awal'] ??= $co->nomor;
                $jumlah['nomor_akhir'] = $co->nomor;
            }

            return $jumlah;
        });
    }

    private function simpanSiswa(CustomerOrder $co, array $daftar, ?int $penyediaId, array $kolom): void
    {
        // Ribuan siswa: audit per baris dimatikan; order dan itemnya tetap teraudit.
        Siswa::withoutAuditing(fn () => CustomerOrderSiswa::withoutAuditing(function () use ($co, $daftar, $penyediaId, $kolom) {
            foreach ($daftar as $s) {
                $siswa = null;
                if ($s['nisn'] !== null) {
                    $siswa = Siswa::query()->where('id_sekolah', $co->customer_id)->where('nisn', $s['nisn'])->first();
                }
                $siswa ??= Siswa::query()->create([
                    'id_sekolah' => $co->customer_id,
                    'penyedia_id' => $penyediaId,
                    'nama' => $s['nama'],
                    'nama_lengkap' => $s['nama'],
                    'jenis_kelamin' => $s['jenis_kelamin'],
                    'tingkat_kelas' => $s['kelas'],
                    'nisn' => $s['nisn'],
                ]);

                $data = ['customer_order_id' => $co->id, 'siswa_id' => $siswa->id, 'sekolah_id' => $co->customer_id]
                    + array_fill_keys(array_unique(self::BENDERA), false);
                foreach ($s['ukuran'] as $jenis => $u) {
                    if ($kolom['ukuran'][$jenis]['pivot']) {
                        $data[$kolom['ukuran'][$jenis]['pivot']] = $u;
                    }
                }
                foreach (array_keys($s['qty']) as $id) {
                    if ($kolom['qty'][$id]['bendera'] ?? null) {
                        $data[$kolom['qty'][$id]['bendera']] = true;
                    }
                }
                CustomerOrderSiswa::query()->create($data);
            }
        }));
    }

    /** Nomor CO-YYYYMMDD-0001 berikutnya di proyek ini. */
    private function penomoran(): Closure
    {
        $awalan = 'CO-' . now()->format('Ymd') . '-';
        $terakhir = CustomerOrder::withTrashed()->withoutGlobalScope('penyedia_scope')
            ->where('nomor', 'like', $awalan . '%')->lockForUpdate()->orderBy('nomor', 'desc')->value('nomor');
        $urut = $terakhir && preg_match('/-(\d{4,})$/', $terakhir, $m) ? (int) $m[1] : 0;

        return function () use ($awalan, &$urut) {
            return $awalan . str_pad((string) ++$urut, 4, '0', STR_PAD_LEFT);
        };
    }

    // ------------------------------------------------------------------ bantuan

    private function lingkup(Builder $query): Builder
    {
        return $this->saringPenyedia ? ($this->saringPenyedia)($query) : $query;
    }

    private function bendera(string $kunciNama): ?string
    {
        foreach (self::BENDERA as $awal => $kolom) {
            if ($kunciNama === $awal || str_starts_with($kunciNama, $awal . ' ')) {
                return $kolom;
            }
        }

        return null;
    }

    /** L/P dari kolom "L/P", atau dari dua kolom "L" dan "P" berisi 1/0. */
    private function jenisKelaminBaris(array $d): ?string
    {
        if (array_key_exists('jenis_kelamin', $d)) {
            return self::jenisKelamin($d['jenis_kelamin']);
        }

        $l = self::centang($d['l'] ?? null);
        $p = self::centang($d['p'] ?? null);

        return match (true) {
            $l === true && $p !== true => 'L',
            $p === true && $l !== true => 'P',
            default => null,
        };
    }

    /** @return array{0: ?object, 1: ?string} [customer, pesan bila tidak ketemu] */
    private function cariSekolah(?string $nama, ?string $kode): array
    {
        $sekolah = $this->sekolah();
        if ($kode !== null) {
            $k = mb_strtoupper($kode);
            $cocok = $sekolah->filter(fn ($s) => (filled($s->kode_customer) && mb_strtoupper(trim((string) $s->kode_customer)) === $k)
                || (filled($s->npsn) && trim((string) $s->npsn) === $kode));
            if ($cocok->count() === 1) {
                return [$cocok->first(), null];
            }
            if ($cocok->count() > 1) {
                return [null, 'Kode Sekolah ' . $kode . ' dipakai ' . $cocok->count() . ' sekolah.'];
            }
            if ($nama === null) {
                return [null, 'Kode Sekolah ' . $kode . ' tidak ditemukan di proyek ini.'];
            }
        }
        if ($nama === null) {
            return [null, 'Nama Sekolah wajib diisi.'];
        }

        $kunci = ImportMaster::kunci($nama);
        $cocok = $sekolah->filter(fn ($s) => ImportMaster::kunci((string) $s->nama_customer) === $kunci);
        if ($cocok->count() === 1) {
            return [$cocok->first(), null];
        }
        if ($cocok->count() > 1) {
            return [null, 'Nama sekolah "' . $nama . '" dipakai ' . $cocok->count() . ' sekolah (ID ' . $cocok->pluck('id')->implode(', ') . '). Tambahkan kolom "Kode Sekolah".'];
        }

        return [null, 'Sekolah "' . $nama . '" tidak ditemukan di proyek ini. Tambahkan dulu di Master Sekolah, atau samakan namanya dengan sheet Referensi Sekolah.'];
    }

    private function salah(?int $baris, string $data, string $pesan): void
    {
        $this->catat('kesalahan', $baris, $data, $pesan);
    }

    private function catat(string $jenis, ?int $baris, string $data, string $pesan): void
    {
        $this->hasil[$jenis][] = ['baris' => $baris, 'data' => $data, 'pesan' => $pesan];
    }

    /**
     * Angka bulat >= 0 dari sel. Kosong = 0. Desimal, negatif, dan teks ditolak.
     *
     * @return array{0: int, 1: ?string} [nilai, pesan kesalahan]
     */
    public static function bilangan(mixed $nilai): array
    {
        if ($nilai === null || (is_string($nilai) && trim($nilai) === '')) {
            return [0, null];
        }
        $asli = ImportMaster::teks($nilai);
        if (is_float($nilai) && floor($nilai) === $nilai) {
            $nilai = (int) $nilai;
        }
        if (is_string($nilai)) {
            $teks = str_replace(' ', '', trim($nilai));
            if (preg_match('/^\d+$/', $teks) || preg_match('/^\d{1,3}(\.\d{3})+$/', $teks)) {
                $nilai = (int) str_replace('.', '', $teks);
            } elseif (preg_match('/^-?\d+([.,]\d+)?$/', $teks)) {
                $nilai = (float) str_replace(',', '.', $teks);
                $nilai = floor($nilai) === $nilai ? (int) $nilai : $nilai;
            }
        }
        if (! is_int($nilai)) {
            return [0, '"' . $asli . '" harus angka bulat.'];
        }
        if ($nilai < 0) {
            return [0, 'tidak boleh negatif (' . $nilai . ').'];
        }

        return [$nilai, null];
    }

    /** Ukuran rapi: huruf besar, tanpa spasi dan awalan "UK."; 3.0 dari Excel jadi "3". */
    public static function ukuran(mixed $nilai): ?string
    {
        $teks = ImportMaster::teks($nilai);
        if ($teks === null) {
            return null;
        }
        $teks = mb_strtoupper(preg_replace('/\s+/u', '', $teks));
        $teks = preg_replace('/^(UKURAN|UK|SIZE)\.?/u', '', $teks);

        return $teks === '' || $teks === '-' ? null : $teks;
    }

    public static function jenisKelamin(?string $nilai): ?string
    {
        return match (ImportMaster::kunci($nilai)) {
            'l', 'lk', 'laki', 'laki laki', 'pria', 'putra', 'm', 'male' => 'L',
            'p', 'pr', 'perempuan', 'wanita', 'putri', 'f', 'female' => 'P',
            default => null,
        };
    }

    /** Sel centang (format kolom L dan P terpisah): true, false, atau null bila tidak dikenali. */
    public static function centang(?string $nilai): ?bool
    {
        if ($nilai === null || in_array(trim($nilai), ['-', '0'], true)) {
            return false;
        }
        if (in_array(trim($nilai), ['✓', '✔', '√'], true)) {
            return true;
        }
        if (is_numeric($nilai)) {
            return (float) $nilai > 0;
        }

        return match (ImportMaster::kunci($nilai)) {
            'ya', 'y', 'v', 'x', 'true' => true,
            'tidak', 't', 'false' => false,
            default => null,
        };
    }
}
