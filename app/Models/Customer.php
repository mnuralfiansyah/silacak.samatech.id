<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

class Customer extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'kode_customer',
        'nama_customer',
        'jenis_sekolah',
        'no_wa',
        'alamat',
        'provinsi_id',
        'kota_id',
        'kecamatan_id',
        'npsn',
        'nama_kepala_sekolah',
        'no_wa_kepala_sekolah',
        'penyedia_id',

        // Data pengiriman
        'kode_zona',
        'klaster_area',
        'jumlah_siswa',
        'nama_operator',
        'no_wa_operator',
        'link_google_maps',
        'catatan',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
        'jumlah_siswa' => 'integer',
    ];

    public function generateTags(): array
    {
        return ['customer'];
    }

    /**
     * Scope untuk pencarian
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('no_wa', 'like', "%{$search}%")
                ->orWhere('kode_customer', 'like', "%{$search}%")
                ->orWhere('nama_customer', 'like', "%{$search}%")
                ->orWhere('kode_zona', 'like', "%{$search}%")
                ->orWhere('klaster_area', 'like', "%{$search}%");
        });
    }

    public function kota(): BelongsTo
    {
        return $this->belongsTo(Kota::class);
    }

    public function provinsi(): BelongsTo
    {
        return $this->belongsTo(Provinsi::class);
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class);
    }
}
