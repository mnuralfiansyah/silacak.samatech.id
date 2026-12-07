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
        'sekolah_id',
        'ukuran_baju',
        'keterangan_baju',
        'ukuran_celana',
        'keterangan_celana',
        'model_rok_celana',
        'ukuran_rok',
        'keterangan_rok',
        'ukuran_sepatu',
        'is_sabuk',
        'is_jilbab',
        'is_topi',
        'is_kaos_kaki',
        'is_dasi',
        'is_tas',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
        'is_sabuk' => 'boolean',
        'is_jilbab' => 'boolean',
        'is_topi' => 'boolean',
        'is_kaos_kaki' => 'boolean',
        'is_dasi' => 'boolean',
        'is_tas' => 'boolean',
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