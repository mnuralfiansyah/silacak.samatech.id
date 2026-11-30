<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Perusahaan extends Model implements Auditable
{
    use HasFactory, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'perusahaan';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = [
        'nama_perusahaan',
        'alamat',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $perusahaan): void {
            $perusahaan->id = 1;
            $perusahaan->singleton_key = 1;
        });
    }

    /**
     * Identitas perusahaan untuk dokumen cetak. Sumbernya tabel settings
     * (halaman Setting Perusahaan); tabel perusahaan hanya disalin agar tetap sama.
     */
    public static function current(): self
    {
        $perusahaan = new static(static::defaultAttributes());
        $perusahaan->id = 1;

        return $perusahaan;
    }

    public static function defaultAttributes(): array
    {
        return [
            'nama_perusahaan' => Setting::companyName(),
            'alamat' => Setting::companyAddress(),
        ];
    }

    public function generateTags(): array
    {
        return ['perusahaan'];
    }
}
