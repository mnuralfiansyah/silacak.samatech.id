<?php

namespace App\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Contracts\Auditable;

class Siswa extends Model implements Auditable
{
    use \App\Traits\BelongsToProyek;
    use HasFactory, SoftDeletes, HasAudit;
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'id_sekolah',
        'penyedia_id',
        'nis','nisn','nama','nama_lengkap','nama_panggilan','jenis_kelamin','tempat_lahir','tanggal_lahir','agama','kewarganegaraan','golongan_darah',
        'alamat','alamat_jalan','rt','rw','kelurahan','kecamatan','kota','provinsi','kode_pos','no_hp_siswa','email_siswa','tinggi_badan','berat_badan','bahasa_sehari_hari',
        // Keluarga
        'nama_ayah','nik_ayah','ayah_tempat_lahir','ayah_tanggal_lahir','pekerjaan_ayah','ayah_pendidikan','ayah_penghasilan_per_bulan','ayah_no_hp',
        'nama_ibu','nik_ibu','ibu_tempat_lahir','ibu_tanggal_lahir','pekerjaan_ibu','ibu_pendidikan','ibu_penghasilan_per_bulan','ibu_no_hp',
        'nama_wali','hubungan_wali','wali_pekerjaan','wali_pendidikan','alamat_wali','no_hp_wali',
        // Akademik
        'tahun_masuk','tingkat_kelas','jurusan','status_siswa','nomor_ijazah','tanggal_lulus','kelas_paralel','wali_kelas',
        // Sekolah sebelumnya
        'sekolah_asal','jenjang_sebelumnya','nomor_peserta_ujian_sebelumnya','npsn_sekolah_asal','alamat_sekolah_asal',
        // Kondisi khusus
        'disabilitas','kebutuhan_khusus','prestasi','riwayat_penyakit','nomor_kartu_program_pemerintah','status_tempat_tinggal','transportasi',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'ayah_tanggal_lahir' => 'date',
        'ibu_tanggal_lahir' => 'date',
        'tanggal_lulus' => 'date',
        'tahun_masuk' => 'integer',
        'deleted_at' => 'datetime',
    ];

    public function generateTags(): array
    {
        return ['siswa'];
    }

    /**
     * Scope untuk pencarian multi kolom
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('nama', 'like', "%{$search}%")
                ->orWhere('nama_lengkap', 'like', "%{$search}%")
                ->orWhere('nis', 'like', "%{$search}%")
                ->orWhere('nisn', 'like', "%{$search}%")
                ->orWhere('no_hp_siswa', 'like', "%{$search}%")
                ->orWhere('jurusan', 'like', "%{$search}%")
                ->orWhere('tingkat_kelas', 'like', "%{$search}%")
                ->orWhere('status_siswa', 'like', "%{$search}%")
                ->orWhere('kota', 'like', "%{$search}%")
                ->orWhere('provinsi', 'like', "%{$search}%");
        });
    }
}
