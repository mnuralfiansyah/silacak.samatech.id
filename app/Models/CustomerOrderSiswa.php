<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class CustomerOrderSiswa extends Model implements Auditable
{
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'customer_order_siswas';

    protected $fillable = [
        'customer_order_id',
        'siswa_id',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    public function generateTags(): array
    {
        return ['customer_order_siswa'];
    }

    /**
     * Relasi ke Customer Order
     */
    public function customerOrder()
    {
        return $this->belongsTo(CustomerOrder::class, 'customer_order_id');
    }

    /**
     * Relasi ke Siswa
     */
    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    /**
     * Detail item seragam/atribut siswa
     */
    public function items()
    {
        return $this->hasMany(CustomerOrderSiswaItem::class, 'customer_order_siswa_id');
    }
}