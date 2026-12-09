<?php

namespace App\Models;

use App\Support\ProyekAktif;
use App\Traits\BelongsToProyek;
use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Contracts\Auditable;

class Setting extends Model implements Auditable
{
    use HasFactory, SoftDeletes, HasAudit, BelongsToProyek;
    use \OwenIt\Auditing\Auditable;

    public const KEY_APP_NAME = 'app_name';
    public const KEY_APP_TAGLINE = 'app_tagline';
    public const KEY_COMPANY_NAME = 'company_name';
    public const KEY_COMPANY_ADDRESS = 'company_address';
    public const KEY_COMPANY_PHONE = 'company_phone';
    public const KEY_SIGNER_NAME = 'company_signer_name';
    public const KEY_SIGNER_TITLE = 'company_signer_title';
    public const KEY_CONTRACT_NUMBER = 'bast_contract_number';
    public const KEY_KOP_SURAT = 'kop_surat';

    /**
     * Setting yang tidak boleh tampil kosong. Bila isinya kosong, nilai bawaan
     * yang dipakai. Setting lain boleh sengaja dikosongkan.
     */
    public const REQUIRED_KEYS = [
        self::KEY_APP_NAME,
        self::KEY_COMPANY_NAME,
    ];

    /**
     * Nama binding container yang menyimpan semua nilai setting untuk satu request.
     * Binding-nya scoped, jadi di Octane nilainya dibuang setiap request selesai
     * dan perubahan setting langsung terlihat di semua worker.
     */
    public const VALUES_BINDING = 'settings.values';

    public const KOP_SURAT_DIRECTORY = 'settings';

    protected $fillable = [

        'nama_setting',
        'deskripsi',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        $lupakanNilai = fn () => static::forgetLoadedValues();

        static::saved($lupakanNilai);
        static::deleted($lupakanNilai);
        static::restored($lupakanNilai);
    }

    public function generateTags(): array
    {
        return ['setting'];
    }

    /**
     * Scope untuk pencarian
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('nama_setting', 'like', "%{$search}%")
                ->orWhere('deskripsi', 'like', "%{$search}%");
        });
    }

    /**
     * Setting yang dipakai aplikasi (nama aplikasi, perusahaan, kop surat).
     * Diubah lewat halaman Setting Perusahaan, bukan lewat daftar Setting.
     */
    public static function systemKeys(): array
    {
        return array_keys(static::defaultValues());
    }

    public static function isSystemKey(?string $key): bool
    {
        return in_array($key, static::systemKeys(), true);
    }

    public static function appName(): string
    {
        return static::valueFor(static::KEY_APP_NAME);
    }

    public static function appTagline(): string
    {
        return static::valueFor(static::KEY_APP_TAGLINE);
    }

    public static function companyName(): string
    {
        return static::valueFor(static::KEY_COMPANY_NAME);
    }

    public static function companyAddress(): string
    {
        return static::valueFor(static::KEY_COMPANY_ADDRESS);
    }

    public static function companyPhone(): string
    {
        return static::valueFor(static::KEY_COMPANY_PHONE);
    }

    public static function signerName(): string
    {
        return static::valueFor(static::KEY_SIGNER_NAME);
    }

    public static function signerTitle(): string
    {
        return static::valueFor(static::KEY_SIGNER_TITLE);
    }

    public static function contractNumber(): string
    {
        return static::valueFor(static::KEY_CONTRACT_NUMBER);
    }

    public static function kopSuratPath(): string
    {
        return static::valueFor(static::KEY_KOP_SURAT);
    }

    /**
     * Kop hasil unggahan disimpan di disk public folder settings/. Selain itu
     * boleh berupa nama file gambar bawaan di folder public/ (data lama).
     */
    public static function isUploadedKopSurat(string $path): bool
    {
        return str_starts_with($path, static::KOP_SURAT_DIRECTORY . '/');
    }

    /**
     * Gambar kop surat sebagai data URI, supaya dompdf tidak perlu mengambilnya
     * lewat HTTP. Null bila belum ada kop atau filenya hilang.
     */
    public static function kopSuratDataUri(): ?string
    {
        $path = static::kopSuratPath();

        try {
            if (static::isUploadedKopSurat($path)) {
                $disk = Storage::disk('public');

                return $disk->exists($path) ? static::imageDataUri($disk->get($path)) : null;
            }

            // Hanya nama file langsung di public/, tanpa folder, supaya tidak bisa keluar dari sana.
            if (preg_match('/^[A-Za-z0-9_-][A-Za-z0-9._-]*\.(png|jpe?g)$/i', $path) && is_file(public_path($path))) {
                return static::imageDataUri(file_get_contents(public_path($path)));
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Path file gambar kop surat (PNG/JPG) untuk dokumen yang digambar langsung,
     * misalnya FPDF. Null bila belum ada kop atau filenya hilang.
     */
    public static function kopSuratFile(): ?string
    {
        $path = static::kopSuratPath();

        try {
            if (static::isUploadedKopSurat($path)) {
                $disk = Storage::disk('public');
                $file = $disk->exists($path) ? $disk->path($path) : null;
            } elseif (preg_match('/^[A-Za-z0-9_-][A-Za-z0-9._-]*\.(png|jpe?g)$/i', $path) && is_file(public_path($path))) {
                $file = public_path($path);
            } else {
                return null;
            }

            $info = $file ? @getimagesize($file) : false;

            return $info && in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true) ? $file : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private static function imageDataUri(string|false|null $isi): ?string
    {
        if (! is_string($isi) || $isi === '') {
            return null;
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi);

        if (! in_array($mime, ['image/png', 'image/jpeg'], true)) {
            return null;
        }

        return 'data:' . $mime . ';base64,' . base64_encode($isi);
    }

    public static function valueFor(string $key): string
    {
        // Setting sistem adalah data proyek: nama aplikasi, perusahaan, kop, penandatangan.
        $proyek = ProyekAktif::proyekIdentitas();
        if ($proyek && array_key_exists($key, Proyek::KOLOM_SETTING)) {
            $value = trim($proyek->nilaiSetting($key));

            if ($value !== '' || ! in_array($key, static::REQUIRED_KEYS, true)) {
                return $value;
            }

            return static::defaultValue($key);
        }

        $values = static::loadedValues();
        $value = trim((string) ($values[$key] ?? ''));

        if ($value !== '') {
            return $value;
        }

        // Setting opsional yang memang sudah ada barisnya boleh kosong.
        if (array_key_exists($key, $values) && ! in_array($key, static::REQUIRED_KEYS, true)) {
            return '';
        }

        return static::defaultValue($key);
    }

    public static function setValue(string $key, ?string $value): void
    {
        $proyek = ProyekAktif::proyekIdentitas();
        if ($proyek && array_key_exists($key, Proyek::KOLOM_SETTING)) {
            $proyek->{Proyek::KOLOM_SETTING[$key]} = $value;
            $proyek->save();

            return;
        }

        $setting = static::query()
            ->where('nama_setting', $key)
            ->orderByDesc('id')
            ->first();

        if (! $setting) {
            $setting = new static(['nama_setting' => $key]);
        }

        $setting->deskripsi = $value;
        $setting->save();

        static::forgetLoadedValues();
    }

    /**
     * Semua nilai setting, dibaca satu kali per request.
     */
    public static function loadedValues(): array
    {
        $app = app();

        if (! $app->bound(static::VALUES_BINDING)) {
            $app->scoped(static::VALUES_BINDING, fn () => static::readValuesFromDatabase());
        }

        return $app->make(static::VALUES_BINDING);
    }

    public static function forgetLoadedValues(): void
    {
        app()->forgetInstance(static::VALUES_BINDING);
    }

    protected static function readValuesFromDatabase(): array
    {
        try {
            // Bila ada nama setting kembar, baris terbaru yang dipakai.
            return static::query()
                ->orderBy('id')
                ->pluck('deskripsi', 'nama_setting')
                ->all();
        } catch (\Throwable) {
            // Tabel belum dimigrasi: pakai nilai bawaan.
            return [];
        }
    }

    public static function seedApplicationDefaults(array $overrides = []): void
    {
        try {
            if (! Schema::hasTable('settings')) {
                return;
            }
        } catch (\Throwable) {
            return;
        }

        $now = now();

        foreach (array_merge(static::defaultValues(), $overrides) as $key => $value) {
            $exists = DB::table('settings')
                ->where('nama_setting', $key)
                ->whereNull('deleted_at')
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('settings')->insert([
                'nama_setting' => $key,
                'deskripsi' => $value,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        static::forgetLoadedValues();
    }

    /**
     * Nilai awal saat setting belum pernah diisi. Diambil dari .env supaya
     * tidak ada nama perusahaan yang tertanam di kode.
     */
    public static function defaultValues(): array
    {
        $configuredAppName = trim((string) config('app.name'));
        $company = trim((string) config('app.company'));

        $appName = $configuredAppName !== '' && $configuredAppName !== 'Laravel'
            ? $configuredAppName
            : ($company !== '' ? $company : 'Laravel');

        return [
            static::KEY_APP_NAME => $appName,
            static::KEY_APP_TAGLINE => 'Distribution Network System',
            static::KEY_COMPANY_NAME => $company !== '' ? $company : $appName,
            static::KEY_COMPANY_ADDRESS => (string) config('app.address', ''),
            static::KEY_COMPANY_PHONE => '',
            static::KEY_SIGNER_NAME => '',
            static::KEY_SIGNER_TITLE => 'Direktur',
            static::KEY_CONTRACT_NUMBER => '',
            static::KEY_KOP_SURAT => '',
        ];
    }

    public static function defaultValue(string $key): string
    {
        return (string) (static::defaultValues()[$key] ?? '');
    }
}
