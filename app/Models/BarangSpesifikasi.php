<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BarangSpesifikasi extends Model
{
    use \App\Traits\BelongsToProyek;
    use HasFactory, SoftDeletes, HasAudit;

    protected $fillable = [
        'barang_id',
        'detail',
        'penyedia_id',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function media()
    {
        return $this->morphMany(Media::class, 'mediable');
    }
}
