<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class ReceivingBarang extends Model implements Auditable
{
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'receiving_barangs';

    protected $fillable = [
        'receiving_id',

        'penyedia_id',
        // mapping opsional ke PO item
        'purchase_order_barang_id',

        'barang_id',
        'barang_varian_id',

        // self reference untuk varian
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
        return ['receiving_barang'];
    }

    /** ================== RELATIONS ================== */

    public function receiving()
    {
        return $this->belongsTo(Receiving::class, 'receiving_id');
    }

    public function purchaseOrderBarang()
    {
        return $this->belongsTo(PurchaseOrderBarang::class, 'purchase_order_barang_id');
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
    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** ================== SCOPES ================== */

    /** Hanya baris root (tanpa parent) */
    public function scopeRoot($query)
    {
        return $query->whereNull('parent_id');
    }

    /** Pencarian opsional by nama barang / nomor receiving / vendor */
    public function scopeSearch($query, $search)
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        return $query->where(function ($q) use ($search) {
            $q->whereHas('barang', fn($b) => $b->where('nama_barang', 'like', "%{$search}%"))
              ->orWhereHas('receiving', function ($r) use ($search) {
                  $r->where('nomor', 'like', "%{$search}%")
                    ->orWhere('nama_vendor', 'like', "%{$search}%");
              });
        });
    }

    /** ================== (OPSIONAL) SOFT-DELETE CHILDREN ================== */
    // Aktifkan jika ingin child ikut terhapus lunak saat parent dihapus.
    // protected static function booted()
    // {
    //     static::deleting(function ($model) {
    //         if ($model->isForceDeleting()) {
    //             return; // hard-delete: biarkan sesuai constraint DB
    //         }
    //         $model->children()->get()->each->delete();
    //     });
    // }
}
