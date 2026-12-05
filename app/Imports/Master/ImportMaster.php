<?php

namespace App\Imports\Master;

use App\Models\User;
use Carbon\Carbon;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Spatie\Permission\Models\Role;

/**
 * Dasar import master data dari Excel/CSV.
 *
 * - Kolom dikenali dari judulnya (tidak peduli huruf besar/kecil, spasi, tanda baca), bukan dari
 *   urutannya. Kolom yang tidak dikenal diabaikan.
 * - Yang dibaca adalah sheet pertama yang punya kolom utama (kolom wajib pertama) di salah satu
 *   dari 10 baris teratasnya. Sheet "Petunjuk" dan "Referensi ..." dari template dilewati.
 * - Baris yang kolom wajibnya kosong semua (baris kosong, baris TOTAL) dilewati diam-diam.
 * - Baris yang tidak valid dilewati dan dilaporkan; baris lain tetap disimpan.
 * - Data yang sudah ada diperbarui; sel kosong di file tidak menghapus data yang tersimpan.
 * - Semua perubahan dalam satu transaksi: kalau terjadi error tak terduga, tidak ada yang tersimpan.
 * - Data yang dicari dan dibuat mengikuti user yang login: proyek aktif (lewat global scope model)
 *   dan penyedia (lewat penyaring dari controller, sama seperti halaman index).
 */
abstract class ImportMaster
{
    /** Judul sheet template yang bukan data. */
    public const SHEET_PETUNJUK = 'Petunjuk';

    public const AWALAN_SHEET_REFERENSI = 'Referensi ';

    private const PESAN = [
        'required' => ':attribute wajib diisi.',
        'string' => ':attribute harus berupa teks.',
        'integer' => ':attribute harus berupa angka bulat.',
        'numeric' => ':attribute harus berupa angka.',
        'min' => [
            'numeric' => ':attribute minimal :min.',
            'string' => ':attribute minimal :min karakter.',
            'file' => ':attribute minimal :min KB.',
            'array' => ':attribute minimal :min isian.',
        ],
        'max' => [
            'numeric' => ':attribute maksimal :max.',
            'string' => ':attribute maksimal :max karakter.',
            'file' => ':attribute maksimal :max KB.',
            'array' => ':attribute maksimal :max isian.',
        ],
        'date' => ':attribute bukan tanggal yang valid.',
        'email' => ':attribute bukan alamat email yang valid.',
        'in' => ':attribute harus salah satu dari: :values.',
        'regex' => 'Format :attribute tidak valid.',
    ];

    protected array $hasil = [
        'dibuat' => [],
        'diperbarui' => [],
        'tidak_berubah' => 0,
        'gagal' => [],
        'peringatan' => [],
        'akun_dibuat' => [],
        'akun_dilewati' => [],
    ];

    public function __construct(
        protected ?User $user = null,
        private ?Closure $saringPenyedia = null,
    ) {
    }

    /** Nama data untuk judul halaman dan template, misalnya "Vendor". */
    abstract public function nama(): string;

    /**
     * Definisi kolom: kunci => [
     *   'judul' => judul di template, 'alias' => judul lain yang juga dikenali,
     *   'wajib' => bool, 'aturan' => aturan validasi Laravel (tanpa required/nullable),
     *   'keterangan' => teks petunjuk, 'contoh' => contoh isi,
     *   'teks' => bool (diformat teks di template, untuk nomor/kode), 'referensi' => kunci referensi(),
     * ]. Kolom wajib pertama adalah kolom utama.
     *
     * @return array<string, array<string, mixed>>
     */
    abstract public function kolom(): array;

    /** Simpan satu baris yang sudah valid: buat baru atau perbarui yang sudah ada. */
    abstract protected function simpan(int $baris, array $data): void;

    /** Muat data yang sudah ada sebelum baris diproses. */
    protected function siapkan(): void
    {
    }

    /** Rapikan nilai sebelum divalidasi (nomor WA, huruf besar, dsb). */
    protected function rapikan(int $baris, array $data): array
    {
        return $data;
    }

    /** Catatan tambahan di halaman import. @return list<string> */
    public function catatan(): array
    {
        return [];
    }

    /**
     * Daftar pilihan untuk sheet Referensi di template, mengikuti user yang login.
     *
     * @return array<string, array{judul: string, nilai: list<string>}> kunci => judul kolom & isi
     */
    public function referensi(): array
    {
        return [];
    }

    public function namaFileTemplate(): string
    {
        return 'template_import_' . Str::snake(Str::lower($this->nama())) . '.xlsx';
    }

    /** @return list<string> */
    public function judulTemplate(): array
    {
        return array_values(array_map(fn (array $k) => $k['judul'], $this->kolom()));
    }

    public function kolomUtama(): string
    {
        foreach ($this->kolom() as $kunci => $k) {
            if (! empty($k['wajib'])) {
                return $kunci;
            }
        }

        return array_key_first($this->kolom());
    }

    /**
     * @param  UploadedFile|string  $file
     * @return array{dibuat: list<array>, diperbarui: list<array>, tidak_berubah: int, gagal: list<array>, peringatan: list<array>, akun_dibuat: list<array>, akun_dilewati: list<array>}
     */
    public function jalankan($file): array
    {
        [$baris, $peta] = $this->cariTabel($this->bacaSheet($file));

        DB::transaction(function () use ($baris, $peta) {
            $this->siapkan();

            foreach ($baris as $nomor => $sel) {
                $this->prosesBaris($nomor, $sel, $peta);
            }
        });

        return $this->hasil;
    }

    private function prosesBaris(int $nomor, array $sel, array $peta): void
    {
        $data = [];
        foreach ($peta as $indeks => $kunci) {
            $data[$kunci] = self::teks($sel[$indeks] ?? null);
        }

        $kolom = $this->kolom();
        $wajib = array_keys(array_filter($kolom, fn (array $k) => ! empty($k['wajib'])));
        if (! array_filter(array_intersect_key($data, array_flip($wajib)), fn ($v) => $v !== null)) {
            return; // baris kosong / baris TOTAL
        }

        $data = $this->rapikan($nomor, $data);

        $aturan = [];
        $atribut = [];
        foreach ($kolom as $kunci => $k) {
            $aturan[$kunci] = array_merge([! empty($k['wajib']) ? 'required' : 'nullable'], $k['aturan'] ?? []);
            $atribut[$kunci] = $k['judul'];
        }

        $validator = Validator::make($data, $aturan, self::PESAN, $atribut);
        if ($validator->fails()) {
            $this->catat('gagal', $nomor, $this->namaBaris($data), implode(' ', $validator->errors()->all()));

            return;
        }

        $this->simpan($nomor, $data);
    }

    /** @return list<array<int, array>> isi setiap sheet data, baris dan kolom mulai dari 0 */
    private function bacaSheet($file): array
    {
        if ($file instanceof UploadedFile) {
            $path = $file->getRealPath();
            $jenis = match (strtolower($file->getClientOriginalExtension())) {
                'xlsx' => 'Xlsx',
                'xls' => 'Xls',
                'csv' => 'Csv',
                default => IOFactory::identify($path),
            };
        } else {
            $path = (string) $file;
            $jenis = IOFactory::identify($path);
        }

        $reader = IOFactory::createReader($jenis);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);

        $sheets = [];
        foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
            $judul = $sheet->getTitle();
            if ($judul === self::SHEET_PETUNJUK || str_starts_with($judul, self::AWALAN_SHEET_REFERENSI)) {
                continue;
            }
            $sheets[] = $sheet->toArray(null, true, false, false);
        }
        $spreadsheet->disconnectWorksheets();

        return $sheets;
    }

    /** @return array{0: array<int, array>, 1: array<int, string>} [nomor baris Excel => sel, indeks sel => kunci kolom] */
    private function cariTabel(array $sheets): array
    {
        $petaJudul = [];
        foreach ($this->kolom() as $kunci => $k) {
            foreach ([$k['judul'], ...($k['alias'] ?? [])] as $judul) {
                $petaJudul[self::kunci($judul)] ??= $kunci;
            }
        }

        $utama = $this->kolomUtama();
        foreach ($sheets as $rows) {
            foreach (array_slice($rows, 0, 10, true) as $indeksJudul => $judulBaris) {
                $peta = [];
                foreach ((array) $judulBaris as $indeks => $judul) {
                    $kunci = $petaJudul[self::kunci((string) $judul)] ?? null;
                    if ($kunci !== null && ! in_array($kunci, $peta, true)) {
                        $peta[$indeks] = $kunci;
                    }
                }

                if (in_array($utama, $peta, true)) {
                    $baris = [];
                    foreach (array_slice($rows, $indeksJudul + 1, null, true) as $indeks => $sel) {
                        $baris[$indeks + 1] = (array) $sel; // nomor baris di Excel dimulai dari 1
                    }

                    return [$baris, $peta];
                }
            }
        }

        throw new \RuntimeException(sprintf(
            'Kolom "%s" tidak ditemukan di file. Gunakan template %s yang disediakan, atau pastikan baris judul berisi kolom %s.',
            $this->kolom()[$utama]['judul'],
            $this->nama(),
            $this->kolom()[$utama]['judul']
        ));
    }

    // ----------------------------------------------------------------- bantuan untuk turunan

    /** Saring query ke penyedia user yang login, sama seperti halaman index. */
    protected function lingkup(Builder $query): Builder
    {
        return $this->saringPenyedia ? ($this->saringPenyedia)($query) : $query;
    }

    protected function penyediaId(): ?int
    {
        return $this->user?->penyedia_id ?: null;
    }

    /** Nama yang ditampilkan di laporan untuk satu baris. */
    protected function namaBaris(array $data): string
    {
        return (string) ($data[$this->kolomUtama()] ?? '-');
    }

    /** Isi kolom yang tidak kosong lalu simpan bila ada yang berubah. */
    protected function perbarui(Model $model, array $data, int $baris, string $nama): void
    {
        $model->fill(array_filter($data, fn ($v) => $v !== null));

        if ($model->isDirty()) {
            $model->save();
            $this->catat('diperbarui', $baris, $nama);
        } else {
            $this->hasil['tidak_berubah']++;
        }
    }

    /**
     * Buat akun login. Dilewati (dan dilaporkan) bila username kosong atau sudah dipakai.
     *
     * @param  array<string, mixed>  $atribut  kolom user lain, misalnya customer_id
     */
    protected function buatAkun(int $baris, string $nama, ?string $username, string $password, string $role, array $atribut, string $keteranganPassword): ?User
    {
        if (blank($username)) {
            $this->hasil['akun_dilewati'][] = [$baris, $nama, '-', 'tidak ada nomor WA untuk username'];

            return null;
        }

        $pemakai = User::where('username', $username)->first();
        if ($pemakai) {
            $milik = $pemakai->customer?->nama_customer ?? $pemakai->name ?? "user #{$pemakai->id}";
            $this->hasil['akun_dilewati'][] = [$baris, $nama, $username, 'nomor sudah dipakai akun ' . $milik];

            return null;
        }

        $akun = User::create([
            'name' => $nama,
            'username' => $username,
            'email' => null,
            'password' => $password, // di-hash oleh cast 'hashed' di model User
            ...$atribut,
        ]);
        $akun->assignRole(Role::findOrCreate($role, 'web'));

        $this->hasil['akun_dibuat'][] = [$baris, $nama, $username, $keteranganPassword];

        return $akun;
    }

    protected function catat(string $jenis, int $baris, string $nama, ?string $pesan = null): void
    {
        $this->hasil[$jenis][] = $pesan === null ? [$baris, $nama] : [$baris, $nama, $pesan];
    }

    /** Huruf kecil, tanda baca jadi spasi: "Klaster area (indikatif)" -> "klaster area indikatif". */
    public static function kunci(?string $teks): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower((string) $teks)));
    }

    /** Isi sel jadi teks rapi, atau null bila kosong. Angka dari Excel tidak jadi "6.28E+12". */
    public static function teks(mixed $nilai): ?string
    {
        if ($nilai === null || is_bool($nilai)) {
            return null;
        }

        if (is_float($nilai) && floor($nilai) === $nilai && abs($nilai) < 1e15) {
            $nilai = sprintf('%.0f', $nilai);
        }

        // Tanda kutip di depan dipakai Excel untuk memaksa sel jadi teks.
        $teks = trim(ltrim(trim(preg_replace('/\s+/u', ' ', (string) $nilai)), "'"));

        return $teks === '' ? null : $teks;
    }

    /**
     * Semua nomor telepon dalam satu sel, format 62 seperti form Tambah: "+62813.. / '0822.."
     * jadi ["62813..", "62822.."]. Nomor 08xx jadi 628xx, 8xx (angka 0 hilang di Excel) jadi 628xx.
     *
     * @return list<string>
     */
    public static function semuaNomor(?string $teks): array
    {
        $nomor = [];
        foreach (preg_split('/\s*(?:\/|,|;|\bdan\b|&)\s*/i', (string) $teks) as $bagian) {
            $angka = preg_replace('/\D/', '', $bagian);
            if (strlen($angka) < 8) {
                continue;
            }

            if (str_starts_with($angka, '0')) {
                $angka = '62' . substr($angka, 1);
            } elseif (! str_starts_with($angka, '62')) {
                $angka = '62' . $angka;
            }

            if (strlen($angka) <= 15 && ! in_array($angka, $nomor, true)) {
                $nomor[] = $angka;
            }
        }

        return $nomor;
    }

    /** Tanggal dari sel Excel (nomor seri) atau teks (2010-05-21, 21/05/2010, 21-05-2010). */
    public static function tanggal(?string $nilai): ?string
    {
        if ($nilai === null) {
            return null;
        }

        if (is_numeric($nilai) && (float) $nilai > 0 && (float) $nilai < 2958466) {
            return ExcelDate::excelToDateTimeObject((float) $nilai)->format('Y-m-d');
        }

        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'Y/m/d'] as $format) {
            $tanggal = \DateTime::createFromFormat('!' . $format, $nilai);
            if ($tanggal && $tanggal->format($format) === $nilai) {
                return $tanggal->format('Y-m-d');
            }
        }

        try {
            return Carbon::parse($nilai)->format('Y-m-d');
        } catch (\Throwable) {
            return $nilai; // dibiarkan supaya validasi 'date' melaporkannya
        }
    }

    /** Angka dari teks: "1.234" atau "1,5" -> 1234 / 1.5. Bukan angka dibiarkan untuk validasi. */
    public static function angka(?string $nilai, bool $bulat = true): int|float|string|null
    {
        if ($nilai === null) {
            return null;
        }

        $bersih = str_replace(' ', '', $nilai);
        if ($bulat) {
            $bersih = str_replace(['.', ','], '', $bersih);

            return ctype_digit(ltrim($bersih, '-')) ? (int) $bersih : $nilai;
        }

        $bersih = str_replace(',', '.', $bersih);

        return is_numeric($bersih) ? (float) $bersih : $nilai;
    }
}
