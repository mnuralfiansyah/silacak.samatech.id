<?php

namespace App\Models;

use App\Traits\BelongsToPenyedia;
use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class CustomerOrder extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    public const BUKTI_TERIMA_STATUSES = [
        'belum_upload' => ['label' => 'Belum Upload', 'icon' => 'fas fa-cloud-upload-alt', 'tone' => 'rose'],
        'belum_validasi' => ['label' => 'Belum Validasi', 'icon' => 'fas fa-hourglass-half', 'tone' => 'amber'],
        'sudah_validasi' => ['label' => 'Sudah Validasi', 'icon' => 'fas fa-check-circle', 'tone' => 'emerald'],
    ];

    use BelongsToPenyedia, HasAudit, HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    /** Status order rakitan yang sudah dihitung; null = belum (lihat getStatusOrderAttribute). */
    private ?string $statusRakitan = null;

    protected $fillable = [
        'penyedia_id',
        'nomor', 'tanggal', 'tanggal_deadline', 'customer_id', 'nama_customer', 'catatan', 'jumlah_qty',
        'jumlah_pria', 'jumlah_wanita', 'jumlah_siswa',
        'tanggal_indonesia', 'tanggal_deadline_indonesia',
        'is_verified', 'verified_at', 'verified_by',
        'unverified_at', 'unverified_by', 'unverified_reason',
        'is_verified_sekolah', 'verified_sekolah_at', 'verified_sekolah_by', 'catatan_verifikasi_sekolah',
        'is_selesai', 'selesai_manual', 'selesai_at', 'selesai_by', 'warna',
        'nama_penerima', 'nama_jabatan_penerima', 'nomor_hp_penerima', 'diterima_at', 'diterima_by',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
        'tanggal' => 'date',
        'tanggal_deadline' => 'date',
        'is_verified' => 'boolean',
        'verified_at' => 'datetime',
        'unverified_at' => 'datetime',
        'is_verified_sekolah' => 'boolean',
        'verified_sekolah_at' => 'datetime',
        'is_selesai' => 'boolean',
        'selesai_manual' => 'boolean',
        'selesai_at' => 'datetime',
        'diterima_at' => 'datetime',
        'bukti_terima_uploaded_at' => 'datetime',
        'bukti_terima_validated_at' => 'datetime',
    ];

    public function generateTags(): array
    {
        return ['customer_order'];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    // public function customer_order_siswa()
    // {
    //     return $this->belongsTo(Customer::class, 'customer_order_siswa_id');
    // }


    public function customer_order_siswa()
    {
        return $this->hasMany(CustomerOrderSiswa::class, 'customer_order_id');
    }


    public function barangs()
    {
        return $this->hasMany(CustomerOrderBarang::class, 'customer_order_id');
    }

    public function items()
    {
        return $this->hasMany(CustomerOrderBarang::class, 'customer_order_id');
    }

    public function pengeluarans()
    {
        return $this->hasMany(Pengeluaran::class, 'customer_order_id');
    }

    public function suratJalanCustomers()
    {
        return $this->hasMany(SuratJalanCustomer::class, 'customer_order_id');
    }

    public function media()
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function completionPhotos()
    {
        return $this->media()->where('collection', 'penyelesaian_order');
    }

    public function completionPdfs()
    {
        return $this->media()->where('collection', 'penyelesaian_order_pdf');
    }

    public function verificationNotes()
    {
        return $this->hasMany(SchoolVerificationNote::class)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function buktiTerimaFiles()
    {
        return $this->media()->where('collection', 'bukti_terima_sekolah')->orderBy('id');
    }

    public function buktiTerimaUploader()
    {
        return $this->belongsTo(User::class, 'bukti_terima_uploaded_by');
    }

    public function buktiTerimaValidator()
    {
        return $this->belongsTo(User::class, 'bukti_terima_validated_by');
    }

    public function getStatusBuktiTerimaAttribute(): string
    {
        if ($this->bukti_terima_uploaded_at === null) {
            return 'belum_upload';
        }

        return $this->bukti_terima_validated_at === null ? 'belum_validasi' : 'sudah_validasi';
    }

    public function scopeStatusBuktiTerima($query, string $status)
    {
        return match ($status) {
            'belum_upload' => $query->whereNull('bukti_terima_uploaded_at'),
            'belum_validasi' => $query->whereNotNull('bukti_terima_uploaded_at')->whereNull('bukti_terima_validated_at'),
            'sudah_validasi' => $query->whereNotNull('bukti_terima_uploaded_at')->whereNotNull('bukti_terima_validated_at'),
            default => $query,
        };
    }

    /** Order milik proyek bertipe rakitan (kubar). Order tanpa proyek selalu standar. */
    public function isRakitan(): bool
    {
        return $this->proyek_id !== null
            && in_array((int) $this->proyek_id, Proyek::idRakitan(), true);
    }

    /** Status rakitan yang sudah dihitung bersama order lain (StatusOrderRakitanService::isiStatus). */
    public function pakaiStatusRakitan(string $status): void
    {
        $this->statusRakitan = $status;
    }

    public function getStatusOrderAttribute(): string
    {
        // Proyek rakitan punya aturan sendiri; aturan standar di bawah tidak berubah.
        if ($this->isRakitan()) {
            return $this->statusRakitan ??= app(\App\Services\StatusOrderRakitanService::class)
                ->statusPerOrder([$this->getKey()])[(int) $this->getKey()]
                ?? \App\Services\RingkasanOrderSekolahService::MENUNGGU_SORTING;
        }

        if ($this->diterima_at !== null) {
            return 'selesai';
        }

        if ($this->relatedCount('active_surat_jalan_count', 'suratJalanCustomers') > 0) {
            return 'proses_kirim';
        }

        if ($this->sortingCount() > 0) {
            return 'sorting';
        }

        return 'menunggu_sorting';
    }

    public function getStatusOrderLabelAttribute(): string
    {
        if ($this->isRakitan()) {
            return \App\Services\StatusOrderRakitanService::LABEL[$this->status_order];
        }

        return match ($this->status_order) {
            'sorting' => 'Sorting',
            'proses_kirim' => 'Proses Kirim',
            'selesai' => 'Selesai',
            default => 'Antrian Sorting',
        };
    }

    public function getStatusOrderBadgeAttribute(): string
    {
        return match ($this->status_order) {
            'sorting' => 'badge-info',
            'proses_kirim' => 'badge-primary',
            'selesai' => 'badge-success',
            default => 'badge-warning',
        };
    }

    private function sortingCount(): int
    {
        if (array_key_exists('sorting_pengeluarans_count', $this->attributes)) {
            return (int) $this->attributes['sorting_pengeluarans_count'];
        }

        return $this->pengeluarans()
            ->whereHas('barangs', fn ($query) => $query->where('qty', '>', 0))
            ->count();
    }

    private function relatedCount(string $attribute, string $relation): int
    {
        if (array_key_exists($attribute, $this->attributes)) {
            return (int) $this->attributes[$attribute];
        }

        if ($this->relationLoaded($relation)) {
            return $this->getRelation($relation)->count();
        }

        return $this->{$relation}()->count();
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function unverifier()
    {
        return $this->belongsTo(User::class, 'unverified_by');
    }

    public function sekolahVerifier()
    {
        return $this->belongsTo(User::class, 'verified_sekolah_by');
    }

    public function finisher()
    {
        return $this->belongsTo(User::class, 'selesai_by');
    }

    public function deliveryCompleter()
    {
        return $this->belongsTo(User::class, 'diterima_by');
    }
}
