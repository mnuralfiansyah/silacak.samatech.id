<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Kota extends Model implements Auditable
{
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'kode_kota',
        'nama_kota',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    public function generateTags(): array
    {
        return ['kota'];
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('kode_kota', 'like', "%{$search}%")
              ->orWhere('nama_kota', 'like', "%{$search}%");
        });
    }
}

