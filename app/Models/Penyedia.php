<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Penyedia extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'owner_user_id',
        'nama_penyedia',
        'jenis',
        'deskripsi',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    public function generateTags(): array
    {
        return ['penyedia'];
    }

    /**
     * Scope untuk pencarian
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('no_wa', 'like', "%{$search}%")
                ->orWhere('kode_penyedia', 'like', "%{$search}%")
                ->orWhere('nama_penyedia', 'like', "%{$search}%");
        });
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'penyedia_id');
    }
    
}
