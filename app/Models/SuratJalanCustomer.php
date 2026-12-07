<?php

namespace App\Models;

use App\Traits\BelongsToPenyedia;
use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class SuratJalanCustomer extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    use BelongsToPenyedia, HasAudit, HasFactory, SoftDeletes;
    use \OwenIt\Auditing\Auditable;

    protected $table = 'surat_jalan_customers';

    protected $fillable = [
        'penyedia_id',
        'ongkos_kirim',
        'nomor_surat_jalan',
        'tanggal',
        'tanggal_indonesia',
        'nama_kurir',
        'kurir_id',
        'rincian_koli',
        'nama_ekspedisi',
        'ekspedisi_id',
        'nomor_pengeluaran_barang',
        'pengeluaran_barang_id',
        'customer_order_id',
        'gabung_ke_id',
        'jumlah_koli',
        'jumlah_karung',
        'jumlah_kardus',
        'nama_customer',
        'customer_id',
        'is_terima',
        'status_pengiriman',
        // Pengiriman penerima & sekolah
        'nama_penerima',
        'nama_jabatan_penerima',
        'nomor_hp_penerima',
        'nama_kepala_sekolah',
        'nomor_hp_kepala_sekolah',
        'tanggal_terkirim',
        'tanggal_terima',
        'created_by',
        'last_updated_by',
        'deleted_by',
        'is_verifikasi',

        'catatan',
        'latitude',
        'longitude',

    ];

    /**
     * Isi QR surat jalan: alamat form pengiriman kurir.
     *
     * - id surat jalan adalah primary key satu tabel untuk semua proyek, jadi tidak pernah sama
     *   antar proyek.
     * - ?p= mencantumkan id proyek (bukan kode, karena kode proyek bisa diubah). Saat QR dibuka,
     *   middleware kurir.proyek memastikan proyek surat jalan {id} masih sama; bila tidak, form
     *   tidak dibuka, sehingga QR tidak pernah mengisi surat jalan proyek lain.
     * - Host dari APP_URL, bukan dari request, supaya tetap benar walau PDF dibuka admin dari
     *   alamat lain (misalnya 127.0.0.1).
     */
    public function urlQrPengiriman(): string
    {
        return static::urlQrUntuk($this->getKey(), $this->proyek_id);
    }

    /** Versi statis untuk view cetak, yang hanya butuh id dan proyek_id dari $sj. */
    public static function urlQrUntuk(int|string|null $id, int|string|null $proyekId): string
    {
        return rtrim((string) config('app.url'), '/') . '/pengiriman/' . $id . '/edit'
            . ($proyekId ? '?p=' . (int) $proyekId : '');
    }

    protected $casts = [
        'deleted_at' => 'datetime',
        'tanggal' => 'date',
        'jumlah_koli' => 'integer',
        'ongkos_kirim' => 'integer',
        'jumlah_karung' => 'integer',
        'jumlah_kardus' => 'integer',
        'is_terima' => 'boolean',
        'tanggal_terkirim' => 'datetime',
        'tanggal_terima' => 'datetime',
    ];

    public function generateTags(): array
    {
        return ['surat_jalan_customer'];
    }

    public function kurir()
    {
        return $this->belongsTo(Kurir::class, 'kurir_id');
    }

    public function ekspedisi()
    {
        return $this->belongsTo(Ekspedisi::class, 'ekspedisi_id');
    }

    public function pengeluaranBarang()
    {
        return $this->belongsTo(PengeluaranBarang::class, 'pengeluaran_barang_id');
    }

    public function customerOrder()
    {
        return $this->belongsTo(CustomerOrder::class, 'customer_order_id');
    }

    /**
     * Surat jalan induk tempat surat jalan ini ikut dicetak gabungan.
     */
    public function induk()
    {
        return $this->belongsTo(self::class, 'gabung_ke_id');
    }

    /**
     * Surat jalan lain yang ikut dicetak gabungan dengan surat jalan ini (sebagai induk).
     */
    public function anggotaGabungan()
    {
        return $this->hasMany(self::class, 'gabung_ke_id');
    }

    /**
     * Semua surat jalan aktif dalam order yang sama, termasuk surat jalan ini sendiri.
     */
    public function saudaraSatuOrder()
    {
        return $this->hasMany(self::class, 'customer_order_id', 'customer_order_id');
    }

    public function pengeluarans()
    {
        return $this->belongsToMany(
            Pengeluaran::class,
            'surat_jalan_customer_pengeluaran',
            'surat_jalan_customer_id',
            'pengeluaran_id'
        )->withTimestamps();
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    // Media attachments
    public function media()
    {
        return $this->morphMany(\App\Models\Media::class, 'mediable');
    }

    public function images()
    {
        return $this->media()->where('collection', 'pengiriman');
    }

    public function deliveryPdfs()
    {
        return $this->media()->where('collection', 'pengiriman_pdf');
    }

    public function dokumenTambahans()
    {
        return $this->media()->where('collection', 'dokumen_tambahan')->latest('id');
    }
}
