<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use OwenIt\Auditing\Contracts\Auditable;

/**
 * Satu file dokumen BAST (PDF atau foto). Satu BAST boleh punya beberapa dokumen.
 */
class BastDokumen extends Model implements Auditable
{
    use HasAudit;
    use \OwenIt\Auditing\Auditable;

    public const MAKS_PER_BAST = 10;

    public const MAKS_UKURAN_KB = 5120;

    public const EKSTENSI = ['pdf', 'jpg', 'jpeg', 'png'];

    protected $table = 'bast_dokumens';

    protected $fillable = [
        'bast_id',
        'path',
        'nama',
        'ukuran',
        'urutan',
    ];

    protected $casts = [
        'ukuran' => 'integer',
        'urutan' => 'integer',
    ];

    public function generateTags(): array
    {
        return ['bast'];
    }

    public function bast(): BelongsTo
    {
        return $this->belongsTo(Bast::class);
    }

    /** "pdf" atau "gambar", dari ekstensi file tersimpan (ditebak dari isi file saat diunggah). */
    public function getJenisAttribute(): string
    {
        return strtolower(pathinfo($this->path, PATHINFO_EXTENSION)) === 'pdf' ? 'pdf' : 'gambar';
    }

    /** Data kartu dan jendela pratinjau dokumen di halaman BAST. */
    public function dataPratinjau(): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'jenis' => $this->jenis,
            'ukuran' => $this->ukuran,
            'url' => route('basts.dokumen', [$this->bast_id, $this->id]),
        ];
    }
}
