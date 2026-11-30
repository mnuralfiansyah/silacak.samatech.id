<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Barang extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'barcode_barang',
        'kode_barang',
        'nama_barang',
        'deskripsi',
        'satuan',
        'kategori_barang_id',
        'gender',
        'penyedia_id',
        'harga',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
        'harga' => 'integer',
    ];

    /**
     * Attributes to include in the Audit.
     */
    // protected $auditInclude = [
    //     'barcode_barang',
    //     'kode_barang',
    //     'nama_barang',
    //     'deskripsi',
    //     'satuan',
    // ];

    /**
     * Attributes to exclude from the Audit.
     */
    // protected $auditExclude = [];

    /**
     * Generating tags for each model audited.
     */
    public function generateTags(): array
    {
        return ['barang'];
    }

    /**
     * Scope untuk pencarian
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('barcode_barang', 'like', "%{$search}%")
                ->orWhere('kode_barang', 'like', "%{$search}%")
                ->orWhere('nama_barang', 'like', "%{$search}%");
        });
    }

    /**
     * Scope untuk filter by satuan
     */
    public function scopeBySatuan($query, $satuan)
    {
        return $query->where('satuan', $satuan);
    }

    public function varians()
    {
        return $this->hasMany(\App\Models\BarangVarian::class, 'barang_id');
    }

    public function spesifikasis()
    {
        return $this->hasMany(\App\Models\BarangSpesifikasi::class, 'barang_id');
    }

    public function stokBarangs()
    {
        return $this->hasMany(\App\Models\StokBarang::class, 'barang_id');
    }

    public function penyedia()
    {
        return $this->belongsTo(\App\Models\Penyedia::class, 'penyedia_id');
    }
}
