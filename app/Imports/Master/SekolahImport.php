<?php

namespace App\Imports\Master;

use App\Models\Customer;
use App\Models\Kecamatan;
use App\Models\Kota;
use App\Models\Provinsi;
use Illuminate\Support\Collection;

/**
 * Import Data Sekolah (tabel customers). File "DAFTAR PENGIRIMAN ..." bisa diunggah apa adanya.
 *
 * Sekolah yang sudah ada dicocokkan lewat NPSN, atau lewat nama bila NPSN kosong. Kecamatan dicari
 * di master kecamatan; kota dan provinsi diturunkan dari kode kecamatan (kode BPS).
 *
 * Sekolah baru dibuatkan akun login seperti di form Tambah Sekolah: username dan password = nomor
 * WA sekolah format 62. Kalau file tidak punya kolom WA sekolah, dipakai nomor HP PIC kepala
 * sekolah. Akun tidak dibuat bila nomornya kosong atau sudah dipakai user lain (misalnya satu
 * kepala sekolah memegang dua sekolah); sekolahnya tetap tersimpan dan dilaporkan.
 */
class SekolahImport extends ImportMaster
{
    /** Kolom import yang bukan kolom tabel customers: dicari ke master wilayah. */
    private const KOLOM_WILAYAH = ['kecamatan', 'kota'];

    /** @var Collection<string, Collection<int, Kecamatan>> */
    private Collection $kecamatanPerNama;

    /** @var array<string, Kota> */
    private array $kotaPerKode = [];

    /** @var array<string, list<Kota>> */
    private array $kotaPerNama = [];

    /** @var array<string, int> */
    private array $provinsiPerKode = [];

    /** @var array<string, Customer> */
    private array $sekolahPerNpsn = [];

    /** @var array<string, Customer> */
    private array $sekolahPerNama = [];

    public function nama(): string
    {
        return 'Sekolah';
    }

    public function kolom(): array
    {
        return [
            'nama_customer' => [
                'judul' => 'Nama Sekolah', 'wajib' => true,
                'aturan' => ['string', 'max:255'],
                'keterangan' => 'Sekolah yang namanya sudah ada akan diperbarui.', 'contoh' => 'SD NEGERI BASIRIH 3',
            ],
            'jenis_sekolah' => [
                'judul' => 'Jenjang', 'alias' => ['Jenis Sekolah', 'Jenjang Sekolah'],
                'aturan' => ['string', 'max:20'],
                'keterangan' => 'Opsional. Jenjang sekolah, misalnya SD atau SMP (dipakai filter jenis sekolah).', 'contoh' => 'SD',
            ],
            'npsn' => [
                'judul' => 'NPSN',
                'aturan' => ['string', 'max:20'], 'teks' => true,
                'keterangan' => 'Bila diisi, sekolah dicocokkan lewat NPSN lebih dulu.', 'contoh' => '30304001',
            ],
            'no_wa' => [
                'judul' => 'No WA Sekolah', 'alias' => ['WA Sekolah', 'No WhatsApp Sekolah', 'HP Sekolah'],
                'aturan' => ['string', 'max:20'], 'teks' => true,
                'keterangan' => 'Username & password akun sekolah (format 62). Bila kosong, dipakai HP PIC.', 'contoh' => '081234567890',
            ],
            'kecamatan' => [
                'judul' => 'Kecamatan',
                'aturan' => ['string', 'max:255'], 'referensi' => 'kecamatan',
                'keterangan' => 'Harus sama dengan nama di master kecamatan (lihat sheet Referensi Kecamatan). Kota & provinsi diisi otomatis.', 'contoh' => 'Banjarmasin Barat',
            ],
            'kota' => [
                'judul' => 'Kota/Kabupaten', 'alias' => ['Kota', 'Kabupaten/Kota', 'Kabupaten'],
                'aturan' => ['string', 'max:255'],
                'keterangan' => 'Opsional, hanya perlu bila nama kecamatan ada di lebih dari satu kota.', 'contoh' => 'Banjarmasin',
            ],
            'kode_zona' => [
                'judul' => 'Kode Zona', 'alias' => ['Zona'],
                'aturan' => ['string', 'max:20'],
                'keterangan' => 'Zona pengiriman, otomatis huruf besar.', 'contoh' => 'BJM-01',
            ],
            'klaster_area' => [
                'judul' => 'Klaster Area', 'alias' => ['Klaster area (indikatif)', 'Klaster'],
                'aturan' => ['string', 'max:100'],
                'contoh' => 'BASIRIH',
            ],
            'alamat' => [
                'judul' => 'Alamat Sekolah', 'alias' => ['Alamat'],
                'aturan' => ['string', 'max:1000'],
                'contoh' => 'Jl. Banyiur Dalam RT 16, Kel. Basirih',
            ],
            'jumlah_siswa' => [
                'judul' => 'Jumlah Siswa', 'alias' => ['Siswa/Paket', 'Jumlah Peserta', 'Peserta'],
                'aturan' => ['integer', 'min:0'],
                'keterangan' => 'Angka.', 'contoh' => '43',
            ],
            'nama_kepala_sekolah' => [
                'judul' => 'PIC Kepala Sekolah', 'alias' => ['Nama Kepala Sekolah', 'Kepala Sekolah'],
                'aturan' => ['string', 'max:100'],
                'contoh' => 'Armini, S.Pd',
            ],
            'no_wa_kepala_sekolah' => [
                'judul' => 'HP PIC', 'alias' => ['HP Kepala Sekolah', 'No WA Kepala Sekolah', 'WA Kepala Sekolah'],
                'aturan' => ['string', 'max:20'], 'teks' => true,
                'keterangan' => 'Bila berisi dua nomor ("0812... / 0813..."), nomor kedua disimpan di Catatan.', 'contoh' => '082255998834',
            ],
            'nama_operator' => [
                'judul' => 'Guru / Operator', 'alias' => ['Nama Operator', 'Operator'],
                'aturan' => ['string', 'max:255'],
                'contoh' => 'Haris Fadilah',
            ],
            'no_wa_operator' => [
                'judul' => 'HP Guru / Operator', 'alias' => ['HP Operator', 'No WA Operator'],
                'aturan' => ['string', 'max:100'], 'teks' => true,
                'keterangan' => 'Boleh lebih dari satu nomor, pisahkan dengan "/".', 'contoh' => '081278628493',
            ],
            'link_google_maps' => [
                'judul' => 'Google Maps', 'alias' => ['Google Maps (pencarian)', 'Link Google Maps'],
                'aturan' => ['string', 'max:2000'],
                'contoh' => 'https://maps.google.com/?q=SD+NEGERI+BASIRIH+3',
            ],
            'catatan' => [
                'judul' => 'Catatan', 'alias' => ['Keterangan'],
                'aturan' => ['string', 'max:1000'],
                'contoh' => 'Konfirmasi lokasi sebelum berangkat.',
            ],
        ];
    }

    public function referensi(): array
    {
        return [
            'kecamatan' => [
                'judul' => 'Nama Kecamatan',
                'nilai' => Kecamatan::query()->orderBy('nama_kecamatan')->pluck('nama_kecamatan')->filter()->unique()->values()->all(),
            ],
        ];
    }

    public function catatan(): array
    {
        return [
            'File daftar pengiriman (misalnya DAFTAR PENGIRIMAN BANJARMASIN.xlsx) bisa langsung diunggah tanpa diubah.',
            'Sekolah baru dibuatkan akun login dengan username dan password = nomor WA sekolah (format 62), sama seperti form Tambah Sekolah.',
        ];
    }

    protected function siapkan(): void
    {
        $this->kecamatanPerNama = Kecamatan::query()
            ->get(['id', 'kode_kecamatan', 'nama_kecamatan'])
            ->groupBy(fn (Kecamatan $k) => self::kunci($k->nama_kecamatan));

        foreach (Kota::query()->get(['id', 'kode_kota', 'nama_kota']) as $kota) {
            $this->kotaPerKode[(string) $kota->kode_kota] = $kota;

            $kunci = self::kunci($kota->nama_kota);
            $this->kotaPerNama[$kunci][] = $kota;
            $pendek = self::tanpaAwalanKota($kunci);
            if ($pendek !== $kunci) {
                $this->kotaPerNama[$pendek][] = $kota;
            }
        }

        $this->provinsiPerKode = Provinsi::query()->pluck('id', 'kode_propinsi')->all();

        foreach ($this->lingkup(Customer::query())->orderBy('id')->get() as $sekolah) {
            $this->ingatSekolah($sekolah, false);
        }
    }

    protected function rapikan(int $baris, array $data): array
    {
        $nama = (string) ($data['nama_customer'] ?? '-');

        if (isset($data['kode_zona'])) {
            $data['kode_zona'] = mb_strtoupper($data['kode_zona']);
        }
        $data['jumlah_siswa'] = self::angka($data['jumlah_siswa'] ?? null);

        // HP PIC bisa berisi dua nomor: nomor pertama untuk kepala sekolah, sisanya dicatat.
        if (isset($data['no_wa_kepala_sekolah'])) {
            $nomorPic = self::semuaNomor($data['no_wa_kepala_sekolah']);
            if (! $nomorPic) {
                $this->catat('peringatan', $baris, $nama, 'HP PIC "' . $data['no_wa_kepala_sekolah'] . '" bukan nomor telepon, dikosongkan.');
            } elseif (count($nomorPic) > 1) {
                $lain = 'HP PIC lain: ' . implode(' / ', array_slice($nomorPic, 1));
                $data['catatan'] = isset($data['catatan']) ? $data['catatan'] . '; ' . $lain : $lain;
            }
            $data['no_wa_kepala_sekolah'] = $nomorPic[0] ?? null;
        }

        if (isset($data['no_wa_operator'])) {
            $nomorOperator = self::semuaNomor($data['no_wa_operator']);
            $data['no_wa_operator'] = $nomorOperator ? implode(' / ', $nomorOperator) : $data['no_wa_operator'];
        }

        if (isset($data['no_wa'])) {
            $nomor = self::semuaNomor($data['no_wa'])[0] ?? null;
            if ($nomor === null) {
                $this->catat('peringatan', $baris, $nama, 'No WA Sekolah "' . $data['no_wa'] . '" bukan nomor telepon, diabaikan.');
            }
            $data['no_wa'] = $nomor;
        }

        return $data;
    }

    protected function simpan(int $baris, array $data): void
    {
        $nama = $data['nama_customer'];
        $noWaSekolah = $data['no_wa'] ?? null;

        $isi = array_diff_key($data, array_flip([...self::KOLOM_WILAYAH, 'no_wa']));
        $isi += $this->wilayah($baris, $nama, $data['kecamatan'] ?? null, $data['kota'] ?? null);

        $sekolah = $this->cariSekolah($data['npsn'] ?? null, $nama);

        if ($sekolah) {
            // Nama hanya diganti bila memang berbeda (cocok lewat NPSN), bukan sekadar beda huruf besar/spasi.
            if (self::kunci($sekolah->nama_customer) === self::kunci($nama)) {
                unset($isi['nama_customer']);
            }
            // No WA sekolah dipakai sebagai username akun, jadi hanya diganti kalau kolomnya diisi.
            if ($noWaSekolah !== null) {
                $isi['no_wa'] = $noWaSekolah;
            } elseif (blank($sekolah->no_wa) && isset($isi['no_wa_kepala_sekolah'])) {
                $isi['no_wa'] = $isi['no_wa_kepala_sekolah'];
            }

            $this->perbarui($sekolah, $isi, $baris, $nama);
            $this->ingatSekolah($sekolah);

            return;
        }

        $isi['no_wa'] = $noWaSekolah ?? ($isi['no_wa_kepala_sekolah'] ?? null);
        $isi['penyedia_id'] = $this->penyediaId();

        $sekolah = Customer::create(array_filter($isi, fn ($v) => $v !== null));
        $this->ingatSekolah($sekolah);
        $this->catat('dibuat', $baris, $nama);

        $this->buatAkun($baris, $nama, $sekolah->no_wa, (string) $sekolah->no_wa, 'sekolah', ['customer_id' => $sekolah->id], 'sama dengan username');
    }

    /** @return array{kecamatan_id?: int, kota_id?: int, provinsi_id?: int} */
    private function wilayah(int $baris, string $nama, ?string $namaKecamatan, ?string $namaKota): array
    {
        $kota = null;
        if ($namaKota !== null) {
            $kota = $this->cariKota($namaKota);
            if (! $kota) {
                $this->catat('peringatan', $baris, $nama, 'Kota "' . $namaKota . '" tidak ditemukan di master kota.');
            }
        }

        $kecamatan = null;
        if ($namaKecamatan !== null) {
            $calon = $this->kecamatanPerNama->get(self::kunci($namaKecamatan), collect());
            if ($kota && $calon->count() > 1) {
                $calon = $calon->filter(fn (Kecamatan $k) => str_starts_with((string) $k->kode_kecamatan, $kota->kode_kota . '.'));
            }

            if ($calon->count() === 1) {
                $kecamatan = $calon->first();
            } elseif ($calon->isEmpty()) {
                $this->catat('peringatan', $baris, $nama, 'Kecamatan "' . $namaKecamatan . '" tidak ditemukan di master kecamatan.');
            } else {
                $this->catat('peringatan', $baris, $nama, 'Kecamatan "' . $namaKecamatan . '" ada di beberapa kota; isi kolom Kota/Kabupaten supaya bisa dipilih.');
            }
        }

        // Kode wilayah mengikuti kode BPS: kecamatan 63.71.03 ada di kota 63.71, provinsi 63.
        $kodeKecamatan = explode('.', (string) $kecamatan?->kode_kecamatan);
        $kota ??= count($kodeKecamatan) >= 2 ? ($this->kotaPerKode[$kodeKecamatan[0] . '.' . $kodeKecamatan[1]] ?? null) : null;
        $provinsiId = $kota ? ($this->provinsiPerKode[explode('.', (string) $kota->kode_kota)[0]] ?? null) : null;

        return array_filter([
            'kecamatan_id' => $kecamatan?->id,
            'kota_id' => $kota?->id,
            'provinsi_id' => $provinsiId,
        ]);
    }

    private function cariKota(string $nama): ?Kota
    {
        $kunci = self::kunci($nama);
        $calon = $this->kotaPerNama[$kunci] ?? $this->kotaPerNama[self::tanpaAwalanKota($kunci)] ?? [];

        return count($calon) === 1 ? $calon[0] : null;
    }

    private function cariSekolah(?string $npsn, string $nama): ?Customer
    {
        if (self::npsnBerlaku($npsn) && isset($this->sekolahPerNpsn[$npsn])) {
            return $this->sekolahPerNpsn[$npsn];
        }

        return $this->sekolahPerNama[self::kunci($nama)] ?? null;
    }

    /** Sekolah dengan nama/NPSN sama yang muncul lagi di file akan memperbarui yang ini. */
    private function ingatSekolah(Customer $sekolah, bool $timpa = true): void
    {
        $npsn = (string) $sekolah->npsn;
        if (self::npsnBerlaku($npsn) && ($timpa || ! isset($this->sekolahPerNpsn[$npsn]))) {
            $this->sekolahPerNpsn[$npsn] = $sekolah;
        }

        $nama = self::kunci($sekolah->nama_customer);
        if ($nama !== '' && ($timpa || ! isset($this->sekolahPerNama[$nama]))) {
            $this->sekolahPerNama[$nama] = $sekolah;
        }
    }

    private static function tanpaAwalanKota(string $kunci): string
    {
        return preg_replace('/^(kota|kab|kabupaten|kotamadya)\s+/', '', $kunci);
    }

    private static function npsnBerlaku(?string $npsn): bool
    {
        return $npsn !== null && preg_match('/\d/', $npsn) === 1;
    }
}
