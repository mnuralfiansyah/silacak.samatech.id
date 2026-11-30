<?php

namespace App\Models;

use App\Traits\HasAudit;
use App\Traits\BelongsToPenyedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class PurchaseOrder extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    use HasFactory, SoftDeletes, HasAudit, BelongsToPenyedia;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'penyedia_id',
        'nomor',
        'tanggal',
        'tanggal_deadline',
        
        'deadline_progress',
        'deadline_barang_tiba',


        'vendor_id',
        'catatan',
        'jumlah_qty',

        // --- Kolom tambahan verifikasi dan status ---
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
    ];

    protected $casts = [
        'deleted_at'       => 'datetime',
        'tanggal'          => 'date',
        'tanggal_deadline' => 'date',

        'is_verified'      => 'boolean',
        'verified_at'      => 'datetime',
        'unverified_at'    => 'datetime',
        'is_selesai'       => 'boolean',
        'selesai_at'       => 'datetime',
    ];

    public function generateTags(): array
    {
        return ['purchase_order'];
    }

    /**
     * Scope pencarian: nomor / vendor.nama_vendor
     */
    public function scopeSearch($query, $search)
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        return $query->where(function ($q) use ($search) {
            $q->where('nomor', 'like', "%{$search}%")
                ->orWhereHas('vendor', function ($v) use ($search) {
                    $v->where('nama_vendor', 'like', "%{$search}%");
                });
        });
    }

    // Relations
    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function barangs()
    {
        return $this->hasMany(PurchaseOrderBarang::class, 'purchase_order_id');
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderBarang::class, 'purchase_order_id');
    }

    /** Jika perlu semua detail (parent + child) */
    public function semuaBarangs()
    {
        return $this->hasMany(PurchaseOrderBarang::class, 'purchase_order_id');
    }

    // App\Models\PurchaseOrder.php

    public function verifier()
    {
        return $this->belongsTo(\App\Models\User::class, 'verified_by');
    }
    public function unverifier()
    {
        return $this->belongsTo(\App\Models\User::class, 'unverified_by');
    }
    public function finisher()
    {
        return $this->belongsTo(\App\Models\User::class, 'selesai_by');
    }

    public function media()
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function images()
    {
        return $this->media()->where('collection', 'purchase_order_images');
    }
}
