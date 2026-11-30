<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Receiving extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'receivings';

    protected $fillable = [
        'nomor',
        'purchase_order_id',
        'penyedia_id',

        'tanggal',
        'tanggal_indonesia',

        'vendor_id',
        'nama_vendor',

        'ekspedisi_id',
        'nama_ekspedisi',

        'gudang_id',

        'biaya_ekspedisi',
        'is_biaya_ekspedisi_lunas',
        'tanggal_lunas_biaya',

        'catatan',

        // Verifikasi dan status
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
        'deleted_at'                 => 'datetime',
        'tanggal'                    => 'date',
        'tanggal_lunas_biaya'        => 'date',
        'is_biaya_ekspedisi_lunas'   => 'boolean',
        'biaya_ekspedisi'            => 'integer',

        'is_verified'                => 'boolean',
        'verified_at'                => 'datetime',
        'unverified_at'              => 'datetime',
        'is_selesai'                 => 'boolean',
        'selesai_at'                 => 'datetime',
    ];

    public function generateTags(): array
    {
        return ['receiving'];
    }

    /** ================== RELATIONS ================== */

    public function vendor()
    {
        return $this->belongsTo(Vendor::class, 'vendor_id');
    }

    public function ekspedisi()
    {
        // Model opsional; sesuaikan jika nama model/table berbeda
        return $this->belongsTo(Ekspedisi::class, 'ekspedisi_id');
    }

    public function gudang()
    {
        return $this->belongsTo(Gudang::class, 'gudang_id');
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function barangs()
    {
        return $this->hasMany(ReceivingBarang::class, 'receiving_id');
    }

    public function items()
    {
        // alias
        return $this->hasMany(ReceivingBarang::class, 'receiving_id');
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

    // Verifier relations (optional helpers)
    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
    public function unverifier()
    {
        return $this->belongsTo(User::class, 'unverified_by');
    }
    public function finisher()
    {
        return $this->belongsTo(User::class, 'selesai_by');
    }

    /** ================== SCOPES ================== */

    /**
     * Pencarian: nomor / vendor / ekspedisi
     */
    public function scopeSearch($query, $search)
    {
        $search = trim((string) $search);
        if ($search === '') return $query;

        return $query->where(function ($q) use ($search) {
            $q->where('nomor', 'like', "%{$search}%")
              ->orWhere('nama_vendor', 'like', "%{$search}%")
              ->orWhere('nama_ekspedisi', 'like', "%{$search}%");
        });
    }
}
