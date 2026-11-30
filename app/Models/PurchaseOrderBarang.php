<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class PurchaseOrderBarang extends Model implements Auditable
{
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'purchase_order_barangs';

    protected $fillable = [
        'purchase_order_id',
        'penyedia_id',
        'barang_id',
        'barang_varian_id',
        'parent_id',
        'qty',
        'satuan',
        'harga',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
        'qty'        => 'integer',
        'harga'      => 'integer',
    ];

    public function generateTags(): array
    {
        return ['purchase_order_barang'];
    }

    // ========== RELATIONS ==========
    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function varianBarang()
    {
        return $this->belongsTo(BarangVarian::class, 'barang_varian_id');
    }

    // Self reference
    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    // Anak/varian
    public function varian()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    // ========== SCOPES ==========
    /** Hanya baris root (tanpa parent) */
    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }

    /** Pencarian opsional */
    public function scopeSearch($query, $search)
    {
        $search = trim((string)$search);
        if ($search === '') return $query;

        return $query->where(function ($q) use ($search) {
            $q->whereHas('barang', fn($b) => $b->where('nama_barang', 'like', "%{$search}%"))
              ->orWhereHas('purchaseOrder.vendor', fn($v) => $v->where('nama_vendor', 'like', "%{$search}%"));
        });
    }

    // ========== (OPSIONAL) Soft-delete child saat parent di-soft-delete ==========
    // Aktifkan jika Anda ingin anak ikut terhapus lunak saat parent dihapus.
    // protected static function booted()
    // {
    //     static::deleting(function ($model) {
    //         if ($model->isForceDeleting()) {
    //             // hard delete: biarkan DB constraint yang atur (nullOnDelete)
    //             return;
    //         }
    //         // soft delete: ikutkan anak
    //         $model->varian()->get()->each->delete();
    //     });
    // }
}
