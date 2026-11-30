<?php

namespace App\Traits;

use App\Observers\AuditObserver;

trait HasAudit
{
    /**
     * Boot the trait.
     */
    protected static function bootHasAudit()
    {
        // Laravel 13 melarang membuat instance model selama model masih booting,
        // sedangkan observe() membuat instance. Daftarkan observer setelah boot selesai.
        static::whenBooted(fn () => static::observe(AuditObserver::class));
    }

    /**
     * Relasi ke User yang membuat record
     */
    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    /**
     * Relasi ke User yang terakhir update record
     */
    public function updater()
    {
        return $this->belongsTo(\App\Models\User::class, 'last_updated_by');
    }

    /**
     * Relasi ke User yang menghapus record
     */
    public function deleter()
    {
        return $this->belongsTo(\App\Models\User::class, 'deleted_by');
    }
}