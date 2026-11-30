<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class PengeluaranAntarGudangBarang extends Model implements Auditable
{
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'pengeluaran_antar_gudang_barangs';

    protected $fillable = [
        'pengeluaran_antar_gudang_id',
        'barang_id',
        'penyedia_id',
        'barang_varian_id',
        'parent_id',
        'qty',
        'satuan',
        'harga',
        'created_by',
        'last_updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
        'qty' => 'integer',
        'harga' => 'integer',
    ];

    public function generateTags(): array
    {
        return ['pengeluaran_antar_gudang_barang'];
    }

    public function pengeluaranAntarGudang()
    {
        return $this->belongsTo(PengeluaranAntarGudang::class, 'pengeluaran_antar_gudang_id');
    }
    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }
    public function varianBarang()
    {
        return $this->belongsTo(BarangVarian::class, 'barang_varian_id');
    }
    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }
    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }
}
