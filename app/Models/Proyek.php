<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Satu proyek (dulu satu branch). Menyimpan identitas yang dipakai di tampilan
 * dan dokumen cetak: nama aplikasi, perusahaan, kop surat, dan penandatangan BAST.
 */
class Proyek extends Model implements Auditable
{
    use SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    public const STATUS = ['aktif' => 'Aktif', 'selesai' => 'Selesai', 'arsip' => 'Arsip'];

    /**
     * Tipe proyek menentukan alur status order sekolah. Standar = alur sorting (srg);
     * Rakitan = barang dirakit di sekolah (kubar), lihat StatusOrderRakitanService.
     * Diisi lewat migration, tidak lewat form, jadi tidak ada di $fillable.
     */
    public const TIPE_STANDAR = 'standar';

    public const TIPE_RAKITAN = 'rakitan';

    public const TIPE = [self::TIPE_STANDAR => 'Standar', self::TIPE_RAKITAN => 'Rakitan'];

    /**
     * Tahap proyek di kartu dashboard superadmin, urut sesuai tampilan. Belum jalan dan
     * Berjalan diturunkan dari status Aktif (lihat statusKartu()), jadi tidak disimpan.
     */
    public const STATUS_KARTU = [
        'berjalan' => 'Berjalan',
        'belum_jalan' => 'Belum jalan',
        'selesai' => 'Selesai',
        'arsip' => 'Arsip',
    ];

    /**
     * Kunci setting sistem (tabel settings) => kolom di tabel proyeks.
     */
    public const KOLOM_SETTING = [
        Setting::KEY_APP_NAME => 'nama_aplikasi',
        Setting::KEY_APP_TAGLINE => 'tagline',
        Setting::KEY_COMPANY_NAME => 'nama_perusahaan',
        Setting::KEY_COMPANY_ADDRESS => 'alamat',
        Setting::KEY_COMPANY_PHONE => 'telepon',
        Setting::KEY_SIGNER_NAME => 'penandatangan_nama',
        Setting::KEY_SIGNER_TITLE => 'penandatangan_jabatan',
        Setting::KEY_CONTRACT_NUMBER => 'nomor_kontrak',
        Setting::KEY_KOP_SURAT => 'kop_surat_path',
    ];

    protected $table = 'proyeks';

    protected $fillable = [
        'kode',
        'nama_aplikasi',
        'tagline',
        'logo_path',
        'warna',
        'tema_sidebar',
        'nama_perusahaan',
        'alamat',
        'telepon',
        'kop_surat_path',
        'penandatangan_nama',
        'penandatangan_jabatan',
        'nomor_kontrak',
        'status',
        'tanggal_mulai',
        'tanggal_selesai',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'deleted_at' => 'datetime',
        // PIN kurir khusus proyek. Disimpan terenkripsi (bukan hash) supaya bisa dicek tidak
        // sama dengan PIN proyek lain. Diisi lewat aturPinKurir(), tidak lewat fill().
        'pin_kurir' => 'encrypted',
    ];

    protected $hidden = ['pin_kurir'];

    public function punyaPinKurir(): bool
    {
        return trim((string) $this->pin_kurir) !== '';
    }

    public function cocokPinKurir(string $pin): bool
    {
        return $this->punyaPinKurir() && hash_equals((string) $this->pin_kurir, trim($pin));
    }

    /** Simpan PIN kurir proyek ini; null menghapusnya (kembali ke PIN umum). */
    public function aturPinKurir(?string $pin): void
    {
        $pin = trim((string) $pin);
        $this->forceFill(['pin_kurir' => $pin === '' ? null : $pin]);
    }

    protected static function booted(): void
    {
        $lupakan = fn () => \App\Support\ProyekAktif::lupakanCache();

        static::saved($lupakan);
        static::deleted($lupakan);
    }

    public function generateTags(): array
    {
        return ['proyek'];
    }

    public function users()
    {
        return $this->hasMany(User::class, 'proyek_id');
    }

    /** Nilai setting sistem dari kolom proyek, atau null bila kunci bukan milik proyek. */
    public function nilaiSetting(string $key): ?string
    {
        $kolom = static::KOLOM_SETTING[$key] ?? null;

        return $kolom ? (string) ($this->{$kolom} ?? '') : null;
    }

    public function isRakitan(): bool
    {
        return $this->tipe === self::TIPE_RAKITAN;
    }

    /**
     * Id semua proyek bertipe rakitan, dihitung sekali per request (dilupakan saat proyek
     * disimpan). Dipakai untuk menentukan aturan status setiap order dari proyek_id-nya.
     *
     * @return list<int>
     */
    public static function idRakitan(): array
    {
        $app = app();
        $kunci = 'proyek.rakitan';

        if (! $app->bound($kunci)) {
            $app->scoped($kunci, function () {
                try {
                    // Dicocokkan lagi di PHP: MySQL tidak membedakan huruf besar dan spasi di
                    // akhir, sedangkan isRakitan() ketat. Keduanya harus sepakat.
                    return DB::table('proyeks')
                        ->where('tipe', self::TIPE_RAKITAN)
                        ->get(['id', 'tipe'])
                        ->filter(fn ($proyek) => $proyek->tipe === self::TIPE_RAKITAN)
                        ->map(fn ($proyek) => (int) $proyek->id)
                        ->values()
                        ->all();
                } catch (\Throwable) {
                    return []; // kolom tipe belum dimigrasi
                }
            });
        }

        return $app->make($kunci);
    }

    public function namaTampil(): string
    {
        return $this->nama_aplikasi ?: ($this->nama_perusahaan ?: $this->kode);
    }

    /**
     * Tahap proyek untuk kartu dashboard. Proyek Aktif masih Belum jalan bila tanggal mulainya
     * belum tiba atau belum ada barang yang disortir; begitu ada sortir, jadi Berjalan.
     */
    public function statusKartu(int $qtyDisortir): string
    {
        if (in_array($this->status, ['selesai', 'arsip'], true)) {
            return $this->status;
        }

        // Tanggal hari ini di WIB, sama seperti tanggal lain di aplikasi (app.timezone = UTC).
        $hariIni = now(env('TIMEZONE_WAKTU', 'Asia/Jakarta'))->toDateString();
        $belumMulai = $this->tanggal_mulai !== null && $this->tanggal_mulai->toDateString() > $hariIni;

        return $belumMulai || $qtyDisortir <= 0 ? 'belum_jalan' : 'berjalan';
    }

    /** Pengganti logo di kartu: kode sampai 5 huruf ditulis utuh, lebih panjang diambil 3 huruf. */
    public function inisial(): string
    {
        $kode = mb_strtoupper(trim((string) ($this->kode ?: $this->namaTampil())));

        return mb_strlen($kode) <= 5 ? $kode : mb_substr($kode, 0, 3);
    }

    /** Folder unggahan logo di disk public. */
    public const LOGO_DIRECTORY = 'proyek/logo';

    public function logoUrl(): ?string
    {
        return static::urlGambar($this->logo_path);
    }

    public function kopUrl(): ?string
    {
        return static::urlGambar($this->kop_surat_path);
    }

    /** Logo sebagai data URI untuk dokumen cetak (dompdf), atau null bila belum ada. */
    public function logoDataUri(): ?string
    {
        $isi = static::isiGambar($this->logo_path);

        if ($isi === null) {
            return null;
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi) ?: 'image/png';

        return 'data:' . $mime . ';base64,' . base64_encode($isi);
    }

    /**
     * URL gambar untuk pratinjau. Path berfolder = unggahan di disk public;
     * nama file saja = gambar bawaan di folder public/ (data lama, misalnya kop_smk.png).
     */
    public static function urlGambar(?string $path): ?string
    {
        $path = trim((string) $path);

        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        if (str_contains($path, '/')) {
            return \Illuminate\Support\Facades\Storage::disk('public')->exists($path)
                ? \Illuminate\Support\Facades\Storage::disk('public')->url($path)
                : null;
        }

        return is_file(public_path($path)) ? asset($path) : null;
    }

    private static function isiGambar(?string $path): ?string
    {
        $path = trim((string) $path);

        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        try {
            if (str_contains($path, '/')) {
                $disk = \Illuminate\Support\Facades\Storage::disk('public');

                return $disk->exists($path) ? $disk->get($path) : null;
            }

            return is_file(public_path($path)) ? (file_get_contents(public_path($path)) ?: null) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }
}
