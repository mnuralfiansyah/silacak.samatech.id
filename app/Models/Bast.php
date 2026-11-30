<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Serah terima BAST & tanda terima ke penyedia. Satu BAST memuat banyak sekolah,
 * dan satu sekolah hanya boleh tercatat di satu BAST yang belum dihapus.
 */
class Bast extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    use HasAudit, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'penyedia_id',
        'tanggal_serah',
        'jam_serah',
        'diterima_oleh',
    ];

    protected $casts = [
        'tanggal_serah' => 'date',
        'deleted_at' => 'datetime',
    ];

    public function generateTags(): array
    {
        return ['bast'];
    }

    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'bast_customers')->withTimestamps();
    }

    /** Dokumen BAST (PDF/foto) sesuai urutan diunggah. */
    public function dokumens(): HasMany
    {
        return $this->hasMany(BastDokumen::class)->orderBy('urutan')->orderBy('id');
    }

    /**
     * Sekolah yang sudah tercatat di BAST aktif (BAST terhapus tidak dihitung).
     * $kecualiBastId dipakai saat edit supaya sekolah milik BAST itu sendiri tetap boleh.
     */
    public static function customerIdsTerpakai(?int $kecualiBastId = null): Builder
    {
        return BastCustomer::query()
            ->select('bast_customers.customer_id')
            ->join('basts', 'basts.id', '=', 'bast_customers.bast_id')
            ->whereNull('basts.deleted_at')
            ->when($kecualiBastId, fn ($q) => $q->where('basts.id', '!=', $kecualiBastId));
    }

    /** Jam tanpa detik, misalnya 09:30. */
    public function getJamSingkatAttribute(): string
    {
        return substr((string) $this->jam_serah, 0, 5);
    }
}
