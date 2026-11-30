<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Ekspedisi extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'kode_ekspedisi',
        'nama_ekspedisi',
        'no_wa',
        'alamat',
        'penyedia_id',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    public function generateTags(): array
    {
        return ['ekspedisi'];
    }

    public function kurirs()
    {
        return $this->hasMany(Kurir::class, 'ekspedisi_id');
    }

    /**
     * Scope untuk pencarian
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('no_wa', 'like', "%{$search}%")
                ->orWhere('kode_ekspedisi', 'like', "%{$search}%")
                ->orWhere('nama_ekspedisi', 'like', "%{$search}%");
        });
    }

    
}
