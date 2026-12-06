<?php

namespace App\Models;

use App\Support\SatuanBarangLama;
use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class SatuanBarang extends Model implements Auditable
{
    use HasAudit, \OwenIt\Auditing\Auditable, SoftDeletes;

    protected $fillable = ['nama_satuan', 'deskripsi'];

    // Master satuan berlaku bersama untuk seluruh penyedia dan proyek.
    public function digunakan(): bool
    {
        return SatuanBarangLama::digunakan($this->nama_satuan);
    }

    public static function pilihan()
    {
        $lama = SatuanBarangLama::sinkronkan();

        // Pertahankan ejaan asli (mis. PASANG/pasang) agar pilihan edit terpilih.
        return static::orderBy('nama_satuan')->pluck('nama_satuan')
            ->merge($lama)->unique()->sort()->values();
    }

    public static function aturan(): \Closure
    {
        $pilihan = static::pilihan()->map(fn ($nama) => mb_strtolower(trim($nama)))->all();

        return function (string $attribute, mixed $value, \Closure $fail) use ($pilihan): void {
            if (! is_string($value) || ! in_array(mb_strtolower(trim($value)), $pilihan, true)) {
                $fail('Satuan belum terdaftar. Tambahkan melalui master Satuan Barang terlebih dahulu.');
            }
        };
    }
}
