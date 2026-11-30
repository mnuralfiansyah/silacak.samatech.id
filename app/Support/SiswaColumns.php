<?php

namespace App\Support;

class SiswaColumns
{
    public static function headings(): array
    {
        return [
            // Identitas Pribadi
            'nis','nisn','nama_lengkap','nama_panggilan','jenis_kelamin','tempat_lahir','tanggal_lahir','agama','kewarganegaraan','golongan_darah',
            'alamat_jalan','rt','rw','kelurahan','kecamatan','kota','provinsi','kode_pos','no_hp_siswa','email_siswa','tinggi_badan','berat_badan','bahasa_sehari_hari',
            // Data Keluarga - Ayah
            'nama_ayah','nik_ayah','ayah_tempat_lahir','ayah_tanggal_lahir','ayah_pekerjaan','ayah_pendidikan','ayah_penghasilan_per_bulan','ayah_no_hp',
            // Data Keluarga - Ibu
            'nama_ibu','nik_ibu','ibu_tempat_lahir','ibu_tanggal_lahir','ibu_pekerjaan','ibu_pendidikan','ibu_penghasilan_per_bulan','ibu_no_hp',
            // Data Keluarga - Wali
            'nama_wali','hubungan_wali','wali_pekerjaan','wali_pendidikan','alamat_wali','no_hp_wali',
            // Data Akademik
            'tahun_masuk','tingkat_kelas','jurusan','status_siswa','nomor_ijazah','tanggal_lulus','kelas_paralel','wali_kelas',
            // Data Sekolah Sebelumnya
            'sekolah_asal','jenjang_sebelumnya','nomor_peserta_ujian_sebelumnya','npsn_sekolah_asal','alamat_sekolah_asal',
            // Kondisi Khusus
            'disabilitas','kebutuhan_khusus','prestasi','riwayat_penyakit','nomor_kartu_program_pemerintah','status_tempat_tinggal','transportasi',
        ];
    }
}

