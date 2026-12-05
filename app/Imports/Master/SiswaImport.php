<?php

namespace App\Imports\Master;

use App\Models\Siswa;
use App\Support\SiswaColumns;

/**
 * Import data siswa. Kolomnya mengikuti SiswaColumns, jadi template lama (judul kolom huruf kecil
 * dengan garis bawah, misalnya "nama_lengkap") tetap terbaca.
 *
 * Siswa yang sudah ada dicocokkan lewat NISN, lalu NIS, lalu nama lengkap + tanggal lahir, dan hanya
 * di antara siswa milik penyedia user yang login. Siswa baru diberi penyedia user yang login.
 */
class SiswaImport extends ImportMaster
{
    /** Judul di template lama => kolom tabel, untuk judul yang berbeda dari nama kolomnya. */
    private const KOLOM_TABEL = [
        'ayah_pekerjaan' => 'pekerjaan_ayah',
        'ibu_pekerjaan' => 'pekerjaan_ibu',
    ];

    /** Kata yang ditulis huruf besar di judul kolom. */
    private const SINGKATAN = ['nis', 'nisn', 'nik', 'rt', 'rw', 'hp', 'npsn'];

    private const TANGGAL = ['tanggal_lahir', 'ayah_tanggal_lahir', 'ibu_tanggal_lahir', 'tanggal_lulus'];

    private const TEKS_PANJANG = ['alamat_jalan', 'alamat_wali', 'alamat_sekolah_asal', 'kebutuhan_khusus', 'prestasi', 'riwayat_penyakit'];

    private const NOMOR = [
        'nis', 'nisn', 'nik_ayah', 'nik_ibu', 'rt', 'rw', 'kode_pos', 'no_hp_siswa', 'ayah_no_hp', 'ibu_no_hp',
        'no_hp_wali', 'nomor_ijazah', 'nomor_peserta_ujian_sebelumnya', 'npsn_sekolah_asal', 'nomor_kartu_program_pemerintah',
    ];

    private const CONTOH = [
        'nis' => '12345', 'nisn' => '0123456789', 'nama_lengkap' => 'Ahmad Fauzi', 'jenis_kelamin' => 'L',
        'tempat_lahir' => 'Banjarmasin', 'tanggal_lahir' => '2012-05-21', 'agama' => 'Islam',
        'tahun_masuk' => '2024', 'tingkat_kelas' => '7', 'no_hp_siswa' => '081234567890',
    ];

    /** @var array<string, Siswa> */
    private array $perNisn = [];

    /** @var array<string, Siswa> */
    private array $perNis = [];

    /** @var array<string, Siswa> */
    private array $perNamaTanggal = [];

    private ?array $kolom = null;

    public function nama(): string
    {
        return 'Siswa';
    }

    public function kolom(): array
    {
        if ($this->kolom !== null) {
            return $this->kolom;
        }

        $kolom = [];
        foreach (SiswaColumns::headings() as $judulLama) {
            $kunci = self::KOLOM_TABEL[$judulLama] ?? $judulLama;
            $aturan = match (true) {
                in_array($kunci, self::TANGGAL, true) => ['date'],
                $kunci === 'tahun_masuk' => ['integer', 'min:1900', 'max:2100'],
                in_array($kunci, ['tinggi_badan', 'berat_badan'], true) => ['integer', 'min:0', 'max:500'],
                $kunci === 'email_siswa' => ['email', 'max:255'],
                in_array($kunci, self::TEKS_PANJANG, true) => ['string', 'max:2000'],
                default => ['string', 'max:255'],
            };

            $kolom[$kunci] = [
                'judul' => self::judul($kunci),
                'alias' => $judulLama !== $kunci ? [$judulLama] : [],
                'wajib' => $kunci === 'nama_lengkap',
                'aturan' => $aturan,
                'teks' => in_array($kunci, self::NOMOR, true),
                'keterangan' => match (true) {
                    $kunci === 'nisn' => 'Bila diisi, siswa dicocokkan lewat NISN.',
                    in_array($kunci, self::TANGGAL, true) => 'Tanggal, misalnya 2012-05-21 atau 21/05/2012.',
                    default => '',
                },
                'contoh' => self::CONTOH[$kunci] ?? '',
            ];
        }

        return $this->kolom = $kolom;
    }

    public function catatan(): array
    {
        return ['Template siswa versi lama (judul kolom seperti nama_lengkap, tanggal_lahir) tetap bisa dipakai.'];
    }

    protected function siapkan(): void
    {
        foreach ($this->lingkup(Siswa::query())->orderBy('id')->get() as $siswa) {
            $this->ingat($siswa, false);
        }
    }

    protected function rapikan(int $baris, array $data): array
    {
        foreach (self::TANGGAL as $kolom) {
            $data[$kolom] = self::tanggal($data[$kolom] ?? null);
        }
        foreach (['tahun_masuk', 'tinggi_badan', 'berat_badan'] as $kolom) {
            $data[$kolom] = self::angka($data[$kolom] ?? null);
        }

        return $data;
    }

    protected function simpan(int $baris, array $data): void
    {
        $nama = $data['nama_lengkap'];
        $siswa = $this->cari($data);

        if ($siswa) {
            if (blank($siswa->nama)) {
                $data['nama'] = $nama;
            }
            $this->perbarui($siswa, $data, $baris, $nama);
            $this->ingat($siswa);

            return;
        }

        $siswa = Siswa::create(array_filter($data, fn ($v) => $v !== null) + [
            'nama' => $nama,
            'penyedia_id' => $this->penyediaId(),
        ]);
        $this->ingat($siswa);
        $this->catat('dibuat', $baris, $nama);
    }

    private function cari(array $data): ?Siswa
    {
        if (filled($data['nisn'] ?? null)) {
            return $this->perNisn[$data['nisn']] ?? null;
        }
        if (filled($data['nis'] ?? null)) {
            return $this->perNis[$data['nis']] ?? null;
        }
        if (filled($data['tanggal_lahir'] ?? null)) {
            return $this->perNamaTanggal[self::kunci($data['nama_lengkap']) . '|' . $data['tanggal_lahir']] ?? null;
        }

        return null;
    }

    private function ingat(Siswa $siswa, bool $timpa = true): void
    {
        $kunci = [];
        if (filled($siswa->nisn)) {
            $kunci[] = ['perNisn', (string) $siswa->nisn];
        }
        if (filled($siswa->nis)) {
            $kunci[] = ['perNis', (string) $siswa->nis];
        }
        if (filled($siswa->nama_lengkap) && $siswa->tanggal_lahir) {
            $kunci[] = ['perNamaTanggal', self::kunci($siswa->nama_lengkap) . '|' . $siswa->tanggal_lahir->format('Y-m-d')];
        }

        foreach ($kunci as [$peta, $nilai]) {
            if ($timpa || ! isset($this->{$peta}[$nilai])) {
                $this->{$peta}[$nilai] = $siswa;
            }
        }
    }

    /** "no_hp_siswa" -> "No HP Siswa", "nisn" -> "NISN". */
    private static function judul(string $kunci): string
    {
        return implode(' ', array_map(
            fn (string $kata) => in_array($kata, self::SINGKATAN, true) ? strtoupper($kata) : ucfirst($kata),
            explode('_', $kunci)
        ));
    }
}
