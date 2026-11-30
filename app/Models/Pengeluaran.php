<?php

namespace App\Models;

use App\Traits\HasAudit;
use App\Traits\BelongsToPenyedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Pengeluaran extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    use HasFactory, SoftDeletes, HasAudit, BelongsToPenyedia;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'pengeluarans';

    protected $fillable = [
        'jumlah_koli',
        'penyedia_id',
        'nomor','customer_order_id','is_full','grand_total','customer_id','nama_customer','gudang_id',
        'tanggal','tanggal_indonesia','catatan',
        'is_verified','verified_at','verified_by',
        'unverified_at','unverified_by','unverified_reason',
        'is_selesai','selesai_at','selesai_by','warna',
        'created_by','last_updated_by','deleted_by',
    ];

    protected $casts = [
        'deleted_at'=>'datetime','tanggal'=>'date','is_full'=>'boolean','is_verified'=>'boolean','verified_at'=>'datetime','unverified_at'=>'datetime','is_selesai'=>'boolean','selesai_at'=>'datetime'
    ];

    public function generateTags(): array { return ['pengeluaran']; }

    public function customer(){ return $this->belongsTo(Customer::class,'customer_id'); }
    public function gudang(){ return $this->belongsTo(Gudang::class,'gudang_id'); }
    public function customerOrder(){ return $this->belongsTo(CustomerOrder::class,'customer_order_id'); }
    public function suratJalanCustomers()
    {
        return $this->belongsToMany(
            SuratJalanCustomer::class,
            'surat_jalan_customer_pengeluaran',
            'pengeluaran_id',
            'surat_jalan_customer_id'
        )->withTimestamps();
    }
    public function barangs(){ return $this->hasMany(PengeluaranBarang::class,'pengeluaran_id'); }
    public function items(){ return $this->hasMany(PengeluaranBarang::class,'pengeluaran_id'); }
    public function creator(){ return $this->belongsTo(User::class,'created_by'); }
    public function updater(){ return $this->belongsTo(User::class,'last_updated_by'); }
    public function deleter(){ return $this->belongsTo(User::class,'deleted_by'); }

    public function verifer(){ return $this->belongsTo(User::class,'verified_by'); }



    // Media attachments
    public function media()
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function images()
    {
        return $this->media()->where('collection', 'pengeluaran_images');
    }
}
