<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class StokBarang extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'stok_barangs';

    protected $fillable = [
        'barang_id',
        'barang_varian_id',
        'gudang_id',
        'qty',
        'satuan',
        'keterangan',
        'ref_model',
        'ref_id',
        'created_by',
        'last_updated_by',
        'deleted_by',
        'penyedia_id',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
        'qty'        => 'integer',
    ];

    public function generateTags(): array
    {
        return ['stok_barang'];
    }

    // Relations
    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function varianBarang()
    {
        return $this->belongsTo(BarangVarian::class, 'barang_varian_id');
    }

    public function gudang()
    {
        return $this->belongsTo(Gudang::class, 'gudang_id');
    }

    // Polymorphic source reference (custom columns)
    public function source()
    {
        // morphTo(name=null, typeColumn='ref_model', idColumn='ref_id')
        return $this->morphTo(null, 'ref_model', 'ref_id');
    }
}
