<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Kecamatan extends Model implements Auditable
{
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'kode_kecamatan',
        'nama_kecamatan',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    public function generateTags(): array
    {
        return ['kecamatan'];
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('kode_kecamatan', 'like', "%{$search}%")
              ->orWhere('nama_kecamatan', 'like', "%{$search}%");
        });
    }
}

