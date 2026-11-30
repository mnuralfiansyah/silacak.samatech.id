<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class BarangVarian extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'barang_id',
        'nama_varian',
        'barcode_varian',
        'penyedia_id',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    /**
     * Tags untuk audit
     */
    public function generateTags(): array
    {
        return ['barang_varian'];
    }

    /**
     * Relasi ke Barang (Parent)
     */
    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    /**
     * Scope untuk pencarian
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('nama_varian', 'like', "%{$search}%")
              ->orWhere('barcode_varian', 'like', "%{$search}%");
        });
    }

    /**
     * Scope untuk filter berdasarkan barang_id
     */
    public function scopeByBarang($query, $barangId)
    {
        return $query->where('barang_id', $barangId);
    }
}
