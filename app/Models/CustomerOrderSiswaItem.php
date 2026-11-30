<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class CustomerOrderSiswaItem extends Model implements Auditable
{
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'customer_order_siswa_items';

    protected $fillable = [
        'customer_order_siswa_id',
        'barang_id',
        'barang_varian_id',
        'ukuran',
        'keterangan',
        'qty',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
        'qty'        => 'integer',
    ];

    public function generateTags(): array
    {
        return ['customer_order_siswa_item'];
    }

    /**
     * Header
     */
    public function customerOrderSiswa()
    {
        return $this->belongsTo(CustomerOrderSiswa::class, 'customer_order_siswa_id');
    }

    /**
     * Barang
     */
    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    /**
     * Varian Barang
     */
    public function varianBarang()
    {
        return $this->belongsTo(BarangVarian::class, 'barang_varian_id');
    }
}