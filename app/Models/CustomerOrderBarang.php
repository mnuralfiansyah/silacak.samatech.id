<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class CustomerOrderBarang extends Model implements Auditable
{
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'customer_order_barangs';

    protected $fillable = [
        'customer_order_id','barang_id','barang_varian_id','parent_id',
        'qty','satuan','harga','penyedia_id','catatan_verifikasi_sekolah',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
        'qty'        => 'integer',
        'harga'      => 'integer',
    ];

    public function generateTags(): array
    {
        return ['customer_order_barang'];
    }

    public function customerOrder(){ return $this->belongsTo(CustomerOrder::class, 'customer_order_id'); }
    public function barang(){ return $this->belongsTo(Barang::class, 'barang_id'); }
    public function varianBarang(){ return $this->belongsTo(BarangVarian::class, 'barang_varian_id'); }
    public function parent(){ return $this->belongsTo(self::class, 'parent_id'); }
    public function varian(){ return $this->hasMany(self::class, 'parent_id'); }
}
