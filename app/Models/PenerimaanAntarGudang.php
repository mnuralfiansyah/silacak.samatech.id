<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class PenerimaanAntarGudang extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'penerimaan_antar_gudangs';

    protected $fillable = [
        'nomor',
        'penyedia_id',
        'pengeluaran_antar_gudang_id',
        'gudang_asal_id',
        'gudang_tujuan_id',
        'tanggal',
        'tanggal_indonesia',
        'catatan',
        'is_verified',
        'verified_at',
        'verified_by',
        'unverified_at',
        'unverified_by',
        'unverified_reason',
        'is_selesai',
        'selesai_at',
        'selesai_by',
        'warna',
        'created_by',
        'last_updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
        'tanggal' => 'date',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'unverified_at' => 'datetime',
        'is_selesai' => 'boolean',
        'selesai_at' => 'datetime',
    ];

    public function generateTags(): array
    {
        return ['penerimaan_antar_gudang'];
    }

    public function gudangAsal()
    {
        return $this->belongsTo(Gudang::class, 'gudang_asal_id');
    }
    public function gudangTujuan()
    {
        return $this->belongsTo(Gudang::class, 'gudang_tujuan_id');
    }

    public function pengeluaran()
    {
        return $this->belongsTo(PengeluaranAntarGudang::class, 'pengeluaran_antar_gudang_id');
    }

    public function barangs()
    {
        return $this->hasMany(PenerimaanAntarGudangBarang::class, 'penerimaan_antar_gudang_id');
    }
    public function items()
    {
        return $this->hasMany(PenerimaanAntarGudangBarang::class, 'penerimaan_antar_gudang_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
    public function updater()
    {
        return $this->belongsTo(User::class, 'last_updated_by');
    }
    public function deleter()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function media()
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function images()
    {
        return $this->media()->where('collection', 'penerimaan_antar_gudang_images');
    }
}
