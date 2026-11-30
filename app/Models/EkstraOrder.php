<?php

namespace App\Models;

use App\Traits\HasAudit;
use App\Traits\BelongsToPenyedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class EkstraOrder extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    use HasFactory, SoftDeletes, HasAudit, BelongsToPenyedia;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'penyedia_id',
        'barang_id',
        'barang_varian_id',
        'parent_id',
        'qty_order',
        'qty_po',
        'qty_ekstra',
        'qty_total',
        'harga',
        'satuan',
        'created_by',
        'last_updated_by',
        'deleted_by',
    ];

    protected $casts = [
        'barang_id' => 'integer',
        'barang_varian_id' => 'integer',
        'parent_id' => 'integer',
        'qty_order' => 'integer',
        'qty_po' => 'integer',
        'qty_ekstra' => 'integer',
        'qty_total' => 'integer',
        'harga' => 'integer',
        'created_by' => 'integer',
        'last_updated_by' => 'integer',
        'deleted_by' => 'integer',
        'deleted_at' => 'datetime',
    ];

    public function generateTags(): array
    {
        return ['ekstra_order'];
    }

    /**
     * Relationships
     */
    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function barangVarian()
    {
        return $this->belongsTo(BarangVarian::class, 'barang_varian_id');
    }

    public function parent()
    {
        return $this->belongsTo(CustomerOrderBarang::class, 'parent_id');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'last_updated_by');
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    /**
     * Scope untuk pencarian
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('satuan', 'like', "%{$search}%")
                ->orWhereHas('barang', function ($q2) use ($search) {
                    $q2->where('nama_barang', 'like', "%{$search}%")
                        ->orWhere('kode_barang', 'like', "%{$search}%");
                });
        });
    }
}
