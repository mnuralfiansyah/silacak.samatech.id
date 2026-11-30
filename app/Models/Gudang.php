<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Gudang extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [

        'nama_gudang',
        'penyedia_id',
        'deskripsi',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    public function generateTags(): array
    {
        return ['gudang'];
    }

    /**
     * Scope untuk pencarian
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('no_wa', 'like', "%{$search}%")
                ->orWhere('kode_gudang', 'like', "%{$search}%")
                ->orWhere('nama_gudang', 'like', "%{$search}%");
        });
    }

    
}
