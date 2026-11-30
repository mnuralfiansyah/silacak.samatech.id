<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Console\Output\ConsoleOutput;

/**
 * 80 sekolah Kab. Barito Utara (tabel customers, id 1-80) dari dump customers.sql database
 * `distribusi`, 15 Oktober 2026. Dump itu tidak bisa diimport langsung karena berisi
 * CREATE TABLE untuk tabel yang sudah ada, dan strukturnya sudah berbeda (sekarang ada
 * kolom nip_kepala_sekolah). Datanya ditanam di konstanta SEKOLAH apa adanya.
 *
 * Id sekolah dipertahankan sama dengan database asal, supaya data lain yang nanti ikut
 * dipindah (order, surat jalan) tetap menunjuk ke sekolah yang benar. Karena itu seeder ini
 * hanya mengisi tabel customers yang masih kosong, atau yang isinya hanya sekolah dari
 * daftar ini. Bila tabel sudah berisi sekolah lain (database klien lain) atau data wilayah
 * Barito Utara belum ada (database test), seeder berhenti tanpa mengubah apa pun.
 *
 * Baris id 1 (SEKOLAH CONTOH) memang sudah dihapus (soft delete) di database asal dan ikut
 * dimasukkan dalam keadaan terhapus. Setiap sekolah yang dimasukkan dicatat di tabel audits
 * (tags = PENANDA), dan catatan itu dipakai untuk membatalkan.
 *
 * Dijalankan oleh migration 2026_10_15_000001_isi_sekolah_barito_utara, jadi hanya sekali.
 * Bisa juga manual:
 *   php artisan db:seed --class=SekolahBaritoUtaraSeeder
 *   SEEDER_DRY_RUN=true php artisan db:seed --class=SekolahBaritoUtaraSeeder
 */
class SekolahBaritoUtaraSeeder extends Seeder
{
    /** Penanda baris audit sekolah yang dimasukkan seeder ini, dipakai untuk membatalkan. */
    private const PENANDA = 'import-sekolah-barito-utara';

    /** Semua baris di dump dibuat dan diubah oleh user id 3 database asal. */
    private const USER_ID = 3;

    /**
     * Id wilayah di database asal => kode wilayahnya. Id di database ini dicari lewat kode,
     * karena urutan data wilayah bisa berbeda antardatabase.
     */
    private const WILAYAH = [
        'provinsi_id' => ['provinsis', 'kode_propinsi', [
            1 => '63', // Kalimantan Selatan, hanya dipakai SEKOLAH CONTOH
            3 => '62', // Kalimantan Tengah
        ]],
        'kota_id' => ['kotas', 'kode_kota', [
            9 => '64.72', // Kota Samarinda, hanya dipakai SEKOLAH CONTOH
            28 => '62.05', // Kab. Barito Utara
        ]],
        'kecamatan_id' => ['kecamatans', 'kode_kecamatan', [
            96 => '64.72.04', // Samarinda Ilir, hanya dipakai SEKOLAH CONTOH
            308 => '62.05.01', // Montallat
            309 => '62.05.02', // Gunung Timang
            310 => '62.05.03', // Gunung Purei
            311 => '62.05.04', // Teweh Timur
            312 => '62.05.05', // Teweh Tengah
            313 => '62.05.06', // Lahei
            314 => '62.05.07', // Teweh Baru
            315 => '62.05.08', // Teweh Selatan
            316 => '62.05.09', // Lahei Barat
        ]],
    ];

    /** Kolom yang menunjuk ke customers; sekolah yang sudah dipakai tidak dihapus saat membatalkan. */
    private const DIPAKAI_DI = [
        ['customer_orders', 'customer_id'],
        ['pengeluarans', 'customer_id'],
        ['surat_jalan_customers', 'customer_id'],
        ['users', 'customer_id'],
        ['customer_order_siswas', 'sekolah_id'],
    ];

    /**
     * Isi customers.sql. Kolom kode_customer, penyedia_id, dan jenis_sekolah kosong di semua
     * baris. Jam ditulis dalam UTC, sama seperti di dump (SET time_zone = "+00:00").
     */
    private const SEKOLAH = [
        ['id' => 1, 'npsn' => '085251334317', 'nama_kepala_sekolah' => 'PAK SAMARAYA', 'no_wa_kepala_sekolah' => '085251334317', 'nama_customer' => 'SEKOLAH CONTOH', 'no_wa' => '6285251334317', 'alamat' => 'JALAN CONTOH', 'provinsi_id' => 1, 'kota_id' => 9, 'kecamatan_id' => 96, 'created_at' => '2026-05-17 01:16:37', 'updated_at' => '2026-06-01 18:10:25', 'deleted_at' => '2026-06-01 18:10:25'],
        ['id' => 2, 'npsn' => '69786235', 'nama_kepala_sekolah' => 'Hartoyo', 'no_wa_kepala_sekolah' => '6281348387079', 'nama_customer' => 'SMA NEGERI 1 TEWEH BARU', 'no_wa' => '6281348387079', 'alamat' => 'Desa Sikui RT.02 Kec.TewehBaru Kab.BaritoUtara', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 314, 'created_at' => '2026-06-02 18:03:40', 'updated_at' => '2026-06-02 18:03:40'],
        ['id' => 3, 'npsn' => '30208731', 'nama_kepala_sekolah' => 'Ade Norhalis', 'no_wa_kepala_sekolah' => '6281347452958', 'nama_customer' => 'SMA PEMBANGUNAN JANGKANG BARU', 'no_wa' => '6281347452958', 'alamat' => 'JL. PEMBANGUNAN DESA JANGKANG BARU', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 316, 'created_at' => '2026-06-02 18:05:25', 'updated_at' => '2026-06-02 18:05:25'],
        ['id' => 4, 'npsn' => '30203967', 'nama_kepala_sekolah' => 'Rinduan', 'no_wa_kepala_sekolah' => '6282150704209', 'nama_customer' => 'SMAN 1 GUNUNG TIMANG', 'no_wa' => '6282150704209', 'alamat' => 'JL. PEMUDA RT IV KOMP JAPUS', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 309, 'created_at' => '2026-06-02 18:06:27', 'updated_at' => '2026-06-02 18:06:27'],
        ['id' => 5, 'npsn' => '30203968', 'nama_kepala_sekolah' => 'Aden Hardi', 'no_wa_kepala_sekolah' => '6281316234041', 'nama_customer' => 'SMAN 1 LAHEI', 'no_wa' => '6281316234041', 'alamat' => 'Jl. Padat Karya Rt. 07', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 313, 'created_at' => '2026-06-02 18:07:33', 'updated_at' => '2026-06-02 18:07:33'],
        ['id' => 6, 'npsn' => '69822725', 'nama_kepala_sekolah' => 'Ika Rusnita Dewi', 'no_wa_kepala_sekolah' => '6281217083750', 'nama_customer' => 'SMAN 1 LAHEI BARAT', 'no_wa' => '6281217083750', 'alamat' => 'Jln. Padat Karya Benao Hilir', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 316, 'created_at' => '2026-06-02 18:08:37', 'updated_at' => '2026-06-02 18:08:37'],
        ['id' => 7, 'npsn' => '30203969', 'nama_kepala_sekolah' => 'Wili Sutomo A Surapati', 'no_wa_kepala_sekolah' => '6281348662301', 'nama_customer' => 'SMAN 1 MONTALLAT', 'no_wa' => '6281348662301', 'alamat' => 'JL. TABIB RT 8 TUMPUNG LAUNG II', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 308, 'created_at' => '2026-06-02 18:09:57', 'updated_at' => '2026-06-02 18:09:57'],
        ['id' => 8, 'npsn' => '30203970', 'nama_kepala_sekolah' => 'Mawardi', 'no_wa_kepala_sekolah' => '6281345618433', 'nama_customer' => 'SMAN 1 MUARA TEWEH', 'no_wa' => '6281345618433', 'alamat' => 'JL. T. SURAPATI MUARA TEWEH NO.43', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 18:10:57', 'updated_at' => '2026-06-02 18:10:57'],
        ['id' => 9, 'npsn' => '30200959', 'nama_kepala_sekolah' => 'Efraim Badeo Rama', 'no_wa_kepala_sekolah' => '6285247746235', 'nama_customer' => 'SMAN 1 TEWEH TIMUR', 'no_wa' => '6285247746235', 'alamat' => 'Jl. Benangin - Muara Teweh KM 2', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 311, 'created_at' => '2026-06-02 18:11:59', 'updated_at' => '2026-06-02 18:11:59'],
        ['id' => 10, 'npsn' => '30203966', 'nama_kepala_sekolah' => 'Eri Simamora', 'no_wa_kepala_sekolah' => '6281258411638', 'nama_customer' => 'SMAN 2 GUNUNG TIMANG', 'no_wa' => '6281258411638', 'alamat' => 'JL. POROS DESA BATU RAYA I', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 309, 'created_at' => '2026-06-02 18:12:56', 'updated_at' => '2026-06-02 18:12:56'],
        ['id' => 11, 'npsn' => '30203965', 'nama_kepala_sekolah' => 'Suriansyah', 'no_wa_kepala_sekolah' => '6285347921344', 'nama_customer' => 'SMAN 2 MONTALLAT', 'no_wa' => '6285347921344', 'alamat' => 'Jl. Negara Kandui Montallat Km. 4,5 Kel. Montallat II, Montallat', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 308, 'created_at' => '2026-06-02 18:13:57', 'updated_at' => '2026-06-02 18:13:57'],
        ['id' => 12, 'npsn' => '30200958', 'nama_kepala_sekolah' => 'Edi Susilo', 'no_wa_kepala_sekolah' => '6281212913705', 'nama_customer' => 'SMAN 2 MUARA TEWEH', 'no_wa' => '6281212913705', 'alamat' => 'JL. Negara Muara Teweh - Banjarmasin Km. 7 No. 43', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 314, 'created_at' => '2026-06-02 18:14:50', 'updated_at' => '2026-06-02 18:14:50'],
        ['id' => 13, 'npsn' => '30205496', 'nama_kepala_sekolah' => 'Syahrul', 'no_wa_kepala_sekolah' => '6281391152405', 'nama_customer' => 'SMAN 3 MUARA TEWEH', 'no_wa' => '6281391152405', 'alamat' => 'Jl. Nusa Indah No. 07', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 315, 'created_at' => '2026-06-02 18:15:37', 'updated_at' => '2026-06-02 18:15:37'],
        ['id' => 14, 'npsn' => '30200975', 'nama_kepala_sekolah' => 'Taryana', 'no_wa_kepala_sekolah' => '6281258348137', 'nama_customer' => 'SMAN 4 MUARA TEWEH', 'no_wa' => '6281258348137', 'alamat' => 'JL. Ronggolawe Rt. 33 Muara Teweh', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 18:16:31', 'updated_at' => '2026-06-02 18:16:31'],
        ['id' => 15, 'npsn' => '30205494', 'nama_kepala_sekolah' => 'Trian Jhon Tlima', 'no_wa_kepala_sekolah' => '6285821324913', 'nama_customer' => 'SMAN 5 MUARA TEWEH', 'no_wa' => '6285821324913', 'alamat' => 'Jl. Padat Karya', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 18:17:22', 'updated_at' => '2026-06-02 18:17:22'],
        ['id' => 16, 'npsn' => '30200960', 'nama_kepala_sekolah' => 'Budiani', 'no_wa_kepala_sekolah' => '6285248946036', 'nama_customer' => 'SMAS PGRI TUMPUNG LAUNG', 'no_wa' => '6285248946036', 'alamat' => 'Jl.Temanggungtua,Gg.Pelajar, No.1 RT.1', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 308, 'created_at' => '2026-06-02 18:18:27', 'updated_at' => '2026-06-02 18:18:27'],
        ['id' => 17, 'npsn' => '69860525', 'nama_kepala_sekolah' => 'Manaserta', 'no_wa_kepala_sekolah' => '6281255052903', 'nama_customer' => 'SMK NEGERI 1 GUNUNG TIMANG', 'no_wa' => '6281255052903', 'alamat' => 'DESA KETAPANG', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 309, 'created_at' => '2026-06-02 18:19:11', 'updated_at' => '2026-06-02 18:19:11'],
        ['id' => 18, 'npsn' => '30203972', 'nama_kepala_sekolah' => 'Rusmin Kasmiri', 'no_wa_kepala_sekolah' => '6285248825662', 'nama_customer' => 'SMK NEGERI 1 TEWEH TIMUR', 'no_wa' => '6285248825662', 'alamat' => 'JL. PELAJAR NO. 10 RT 08 DESA MAMPUAK I', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 311, 'created_at' => '2026-06-02 18:19:56', 'updated_at' => '2026-06-02 18:19:56'],
        ['id' => 19, 'npsn' => '30203971', 'nama_kepala_sekolah' => 'Wahyu Rajendra', 'no_wa_kepala_sekolah' => '6282150641153', 'nama_customer' => 'SMK NEGERI 3 MUARA TEWEH', 'no_wa' => '6282150641153', 'alamat' => 'JL. MUARA TEWEH-PURUK CAHU KM.52 NO.64 DESA SEI RAHAYU II', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 18:20:50', 'updated_at' => '2026-06-02 18:20:50'],
        ['id' => 20, 'npsn' => '30203973', 'nama_kepala_sekolah' => 'Sugiyo', 'no_wa_kepala_sekolah' => '6282254603333', 'nama_customer' => 'SMKN 1 BUKIT SAWIT', 'no_wa' => '6282254603333', 'alamat' => 'JL. H.A.DJ NIHIN', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 315, 'created_at' => '2026-06-02 18:21:37', 'updated_at' => '2026-06-02 18:21:37'],
        ['id' => 21, 'npsn' => '30203974', 'nama_kepala_sekolah' => 'Bidullasri', 'no_wa_kepala_sekolah' => '6285251387667', 'nama_customer' => 'SMKN 1 GUNUNG PUREI', 'no_wa' => '6285251387667', 'alamat' => 'JL. LINTAS KALIMANTAN POROS TENGAH', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 310, 'created_at' => '2026-06-02 18:22:22', 'updated_at' => '2026-06-02 18:22:22'],
        ['id' => 22, 'npsn' => '30203975', 'nama_kepala_sekolah' => 'A Hernadi', 'no_wa_kepala_sekolah' => '6285868600835', 'nama_customer' => 'SMKN 1 MUARA TEWEH', 'no_wa' => '6285868600835', 'alamat' => 'JL. BRIGJEN KATAMSO NO. 10. MUARA TEWEH,  KEC. TEWEH TENGAH,  KAB. BARITO UTARA', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 18:23:09', 'updated_at' => '2026-06-02 18:23:09'],
        ['id' => 23, 'npsn' => '30200957', 'nama_kepala_sekolah' => 'Abdul Wahid', 'no_wa_kepala_sekolah' => '6282148841184', 'nama_customer' => 'SMKN 2 MUARA TEWEH', 'no_wa' => '6282148841184', 'alamat' => 'JL. MUARA TEWEH - PURUK CAHU KM. 7', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 18:25:35', 'updated_at' => '2026-06-02 18:25:35'],
        ['id' => 24, 'npsn' => '30203962', 'nama_kepala_sekolah' => 'Suriyadie', 'no_wa_kepala_sekolah' => '6285251141478', 'nama_customer' => 'SMP NEGERI 1 GUNUNG PUREI', 'no_wa' => '6285251141478', 'alamat' => 'Jl. Pembangunan no.84', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 310, 'created_at' => '2026-06-02 18:30:30', 'updated_at' => '2026-06-17 02:03:43'],
        ['id' => 25, 'npsn' => '70055814', 'nama_kepala_sekolah' => 'SOFIATUN HASANAH', 'no_wa_kepala_sekolah' => '6285654800741', 'nama_customer' => 'SMP ISLAM NURUR RAHMAN', 'no_wa' => '6285654800741', 'alamat' => 'Jl. Giri Kusumo No. 04 RT. 04', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 309, 'created_at' => '2026-06-02 18:31:30', 'updated_at' => '2026-06-02 18:31:30'],
        ['id' => 26, 'npsn' => '30200961', 'nama_kepala_sekolah' => 'Rinie Theresia Indratni', 'no_wa_kepala_sekolah' => '6282352220137', 'nama_customer' => 'SMP NEGERI 1 GUNUNG TIMANG', 'no_wa' => '6282352220137', 'alamat' => 'Jl. A. Yani No. 203 Kandui', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 309, 'created_at' => '2026-06-02 18:32:17', 'updated_at' => '2026-06-02 18:32:17'],
        ['id' => 27, 'npsn' => '30200971', 'nama_kepala_sekolah' => 'Agus Riwayanto', 'no_wa_kepala_sekolah' => '6281254739481', 'nama_customer' => 'SMP NEGERI 2 GUNUNG TIMANG', 'no_wa' => '6281254739481', 'alamat' => 'Jl. Poros Transmigrasi III', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 309, 'created_at' => '2026-06-02 18:33:05', 'updated_at' => '2026-06-02 18:33:06'],
        ['id' => 28, 'npsn' => '30200968', 'nama_kepala_sekolah' => 'Loneng', 'no_wa_kepala_sekolah' => '6282250314232', 'nama_customer' => 'SMP NEGERI 3 GUNUNG TIMANG', 'no_wa' => '6282250314232', 'alamat' => 'Jl. Rahayu No 01', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 309, 'created_at' => '2026-06-02 18:33:53', 'updated_at' => '2026-06-02 18:33:53'],
        ['id' => 29, 'npsn' => '30204389', 'nama_kepala_sekolah' => 'Khairun Nissa', 'no_wa_kepala_sekolah' => '6285751870005', 'nama_customer' => 'SMP NEGERI 4 GUNUNG TIMANG', 'no_wa' => '6285751870005', 'alamat' => 'l. Kandui - Tongka', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 309, 'created_at' => '2026-06-02 18:34:48', 'updated_at' => '2026-06-02 18:34:48'],
        ['id' => 30, 'npsn' => '30200962', 'nama_kepala_sekolah' => 'Apualudin', 'no_wa_kepala_sekolah' => '6281250541231', 'nama_customer' => 'SMP NEGERI 1 LAHEI', 'no_wa' => '6281250541231', 'alamat' => 'Jl. Pembangunan No. 324 Lahei', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 313, 'created_at' => '2026-06-02 18:35:40', 'updated_at' => '2026-06-02 18:35:40'],
        ['id' => 31, 'npsn' => '30203959', 'nama_kepala_sekolah' => 'Endi Widodo', 'no_wa_kepala_sekolah' => '6285751668392', 'nama_customer' => 'SMP NEGERI 4 LAHEI', 'no_wa' => '6285751668392', 'alamat' => 'Jl. Pasar Jumat Desa Inu', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 313, 'created_at' => '2026-06-02 18:36:26', 'updated_at' => '2026-06-02 18:36:26'],
        ['id' => 32, 'npsn' => '30203951', 'nama_kepala_sekolah' => 'Supriyono', 'no_wa_kepala_sekolah' => '6282155249033', 'nama_customer' => 'SMP NEGERI 7 LAHEI', 'no_wa' => '6282155249033', 'alamat' => 'Juju Baru', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 313, 'created_at' => '2026-06-02 18:37:22', 'updated_at' => '2026-06-02 18:37:22'],
        ['id' => 33, 'npsn' => '70013123', 'nama_kepala_sekolah' => 'Marindu', 'no_wa_kepala_sekolah' => '6285754373506', 'nama_customer' => 'SMP YAYASAN PENDIDIKAN BANGKANAI', 'no_wa' => '6285754373506', 'alamat' => "Jl. Karya IDT No. 03 RT. 02 Desa\r\nKarendan", 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 313, 'created_at' => '2026-06-02 18:38:13', 'updated_at' => '2026-06-02 18:38:13'],
        ['id' => 34, 'npsn' => '30203957', 'nama_kepala_sekolah' => 'Marda', 'no_wa_kepala_sekolah' => '6285787000699', 'nama_customer' => 'SMP NEGERI 2 LAHEI', 'no_wa' => '6285787000699', 'alamat' => 'PADAT KARYA BENAO HILIR RT 3', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 316, 'created_at' => '2026-06-02 18:39:06', 'updated_at' => '2026-06-02 18:39:06'],
        ['id' => 35, 'npsn' => '30203953', 'nama_kepala_sekolah' => 'Siter', 'no_wa_kepala_sekolah' => '6282154340135', 'nama_customer' => 'SMP NEGERI 3 LAHEI BARAT', 'no_wa' => '6282154340135', 'alamat' => 'Jalan Desa Nihan Hilir KM.7', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 316, 'created_at' => '2026-06-02 18:40:01', 'updated_at' => '2026-06-02 18:40:01'],
        ['id' => 36, 'npsn' => '30204388', 'nama_kepala_sekolah' => 'Nurjanah', 'no_wa_kepala_sekolah' => '6282251067789', 'nama_customer' => 'SMP NEGERI 5 LAHEI', 'no_wa' => '6282251067789', 'alamat' => 'Jl. Pembangunan No. 01', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 316, 'created_at' => '2026-06-02 18:40:50', 'updated_at' => '2026-06-02 18:40:50'],
        ['id' => 37, 'npsn' => '30203955', 'nama_kepala_sekolah' => 'IYOTSON', 'no_wa_kepala_sekolah' => '6285249146362', 'nama_customer' => 'SMP NEGERI 6 LAHEI BARAT', 'no_wa' => '6285249146362', 'alamat' => 'Desa Luwe Hulu', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 316, 'created_at' => '2026-06-02 18:41:42', 'updated_at' => '2026-06-02 18:41:42'],
        ['id' => 38, 'npsn' => '30200963', 'nama_kepala_sekolah' => 'Sabarahim', 'no_wa_kepala_sekolah' => '6282353393385', 'nama_customer' => 'SMP NEGERI 1 MONTALLAT', 'no_wa' => '6282353393385', 'alamat' => 'Jl. Kihajar Dewantara No.212', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 308, 'created_at' => '2026-06-02 18:42:29', 'updated_at' => '2026-06-02 18:42:29'],
        ['id' => 39, 'npsn' => '30200970', 'nama_kepala_sekolah' => 'Saehun Hasanah', 'no_wa_kepala_sekolah' => '6282256857134', 'nama_customer' => 'SMP NEGERI 2 MONTALLAT', 'no_wa' => '6282256857134', 'alamat' => 'Jl. Gunung Timang No. 03', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 308, 'created_at' => '2026-06-02 18:43:15', 'updated_at' => '2026-06-02 18:43:15'],
        ['id' => 40, 'npsn' => '69953795', 'nama_kepala_sekolah' => 'Rahmat Hidayat', 'no_wa_kepala_sekolah' => '6285250081737', 'nama_customer' => 'SMP NEGERI 3 MONTALLAT', 'no_wa' => '6285250081737', 'alamat' => "Jl. KH. Ahmad Dahlan RT. 1 Desa\r\nSikan", 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 308, 'created_at' => '2026-06-02 18:47:04', 'updated_at' => '2026-06-02 18:47:04'],
        ['id' => 41, 'npsn' => '69786236', 'nama_kepala_sekolah' => 'Nurdin Efendi', 'no_wa_kepala_sekolah' => '6282254154409', 'nama_customer' => 'SMP NEGERI 4 MONTALLAT', 'no_wa' => '6282254154409', 'alamat' => 'Jl. Pembangunan RT. 01', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 308, 'created_at' => '2026-06-02 18:48:00', 'updated_at' => '2026-06-02 18:48:00'],
        ['id' => 42, 'npsn' => '70041720', 'nama_kepala_sekolah' => 'NURFITRIYANI', 'no_wa_kepala_sekolah' => '6282239341700', 'nama_customer' => 'SMP IT NUR AFIFAH', 'no_wa' => '6282239341700', 'alamat' => 'Jl. Revolusi RT. 04 Kel. Jingah', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 314, 'created_at' => '2026-06-02 18:48:49', 'updated_at' => '2026-06-02 18:48:49'],
        ['id' => 43, 'npsn' => '69949257', 'nama_kepala_sekolah' => 'Kunsot', 'no_wa_kepala_sekolah' => '6285753765915', 'nama_customer' => 'SMP NEGERI 1 TEWEH BARU', 'no_wa' => '6285753765915', 'alamat' => 'Jl. Sembilan Satu No. 44 RT. 02', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 314, 'created_at' => '2026-06-02 18:49:47', 'updated_at' => '2026-06-02 18:49:47'],
        ['id' => 44, 'npsn' => '69900737', 'nama_kepala_sekolah' => 'Munawar Halil', 'no_wa_kepala_sekolah' => '6285650853455', 'nama_customer' => 'SMP NEGERI 2 TEWEH BARU', 'no_wa' => '6285650853455', 'alamat' => 'Jl. Negara Km. 27 Desa Sikui', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 314, 'created_at' => '2026-06-02 18:50:31', 'updated_at' => '2026-06-02 18:50:31'],
        ['id' => 45, 'npsn' => '30200967', 'nama_kepala_sekolah' => 'Junaidi', 'no_wa_kepala_sekolah' => '6285348943789', 'nama_customer' => 'SMP NEGERI 3 MUARA TEWEH', 'no_wa' => '6285348943789', 'alamat' => 'Jl. Mangkusari No. 18', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 314, 'created_at' => '2026-06-02 18:51:15', 'updated_at' => '2026-06-02 18:51:15'],
        ['id' => 46, 'npsn' => '30203954', 'nama_kepala_sekolah' => 'Bendiansyahnur', 'no_wa_kepala_sekolah' => '6282153272754', 'nama_customer' => 'SMP NEGERI 4 TEWEH BARU', 'no_wa' => '6282153272754', 'alamat' => 'Jl. Cempaka Rt. Iv Rw O2', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 314, 'created_at' => '2026-06-02 18:52:04', 'updated_at' => '2026-06-02 18:52:04'],
        ['id' => 47, 'npsn' => '30200955', 'nama_kepala_sekolah' => 'Dedy Saputra', 'no_wa_kepala_sekolah' => '6285249158494', 'nama_customer' => 'SMP NEGERI 5 TEWEH BARU', 'no_wa' => '6285249158494', 'alamat' => 'Jl. Panglima Sogo No. 1', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 314, 'created_at' => '2026-06-02 18:52:50', 'updated_at' => '2026-06-02 18:52:50'],
        ['id' => 48, 'npsn' => '30204382', 'nama_kepala_sekolah' => 'Abdul Harist Islamy', 'no_wa_kepala_sekolah' => '6281349796033', 'nama_customer' => 'SMP NEGERI 8 MUARA TEWEH', 'no_wa' => '6281349796033', 'alamat' => 'Jl. Mangkutala No. 2', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 314, 'created_at' => '2026-06-02 18:53:35', 'updated_at' => '2026-06-02 18:53:35'],
        ['id' => 49, 'npsn' => '30204383', 'nama_kepala_sekolah' => 'Titin Sumarni', 'no_wa_kepala_sekolah' => '6281251288655', 'nama_customer' => 'SMP NEGERI 9 MUARA TEWEH', 'no_wa' => '6281251288655', 'alamat' => 'Jl. Muara Teweh - B. Masin Km. 07', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 314, 'created_at' => '2026-06-02 18:54:25', 'updated_at' => '2026-06-02 18:54:25'],
        ['id' => 50, 'npsn' => '69786237', 'nama_kepala_sekolah' => 'Ahmad Rayani', 'no_wa_kepala_sekolah' => '6281347580816', 'nama_customer' => 'SMPN SATAP 1 TEWEH BARU', 'no_wa' => '6281347580816', 'alamat' => "JL. MALAWAKEN - BENANGIN KM\r\n13", 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 314, 'created_at' => '2026-06-02 18:55:13', 'updated_at' => '2026-06-02 18:55:13'],
        ['id' => 51, 'npsn' => '69830680', 'nama_kepala_sekolah' => 'Marzuki Rahmad', 'no_wa_kepala_sekolah' => '6281325322998', 'nama_customer' => 'SMP NEGERI 1 TEWEH SELATAN', 'no_wa' => '6281325322998', 'alamat' => 'JL. Desa RT. 06', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 315, 'created_at' => '2026-06-02 18:56:01', 'updated_at' => '2026-06-02 18:56:02'],
        ['id' => 52, 'npsn' => '30200965', 'nama_kepala_sekolah' => 'Yuyun Hardiyanti', 'no_wa_kepala_sekolah' => '6281345901931', 'nama_customer' => 'SMP NEGERI 5 MUARA TEWEH', 'no_wa' => '6281345901931', 'alamat' => 'Jl. Pendidikan No. 1', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 315, 'created_at' => '2026-06-02 18:56:50', 'updated_at' => '2026-06-02 18:56:50'],
        ['id' => 53, 'npsn' => '30200964', 'nama_kepala_sekolah' => 'Anwar Samsudin', 'no_wa_kepala_sekolah' => '6282149648777', 'nama_customer' => 'SMP NEGERI 6 MUARA TEWEH', 'no_wa' => '6282149648777', 'alamat' => "Jl. Mangkusari No. 1 PIR Butong\r\nBukit Sawit", 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 315, 'created_at' => '2026-06-02 18:57:33', 'updated_at' => '2026-06-02 18:57:33'],
        ['id' => 54, 'npsn' => '69857732', 'nama_kepala_sekolah' => 'Antunadi', 'no_wa_kepala_sekolah' => '6281357970403', 'nama_customer' => 'SMPN SATAP BUNTOK BARU', 'no_wa' => '6281357970403', 'alamat' => 'JL. PEMBANGUNAN NO. 1', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 315, 'created_at' => '2026-06-02 18:58:30', 'updated_at' => '2026-06-02 18:58:30'],
        ['id' => 55, 'npsn' => '70004059', 'nama_kepala_sekolah' => 'SITI NURULYAKIN', 'no_wa_kepala_sekolah' => '6281255421551', 'nama_customer' => 'SMP ISLAM TERPADU MUHAMMADIYAH MUARA TEWEH', 'no_wa' => '6281255421551', 'alamat' => "Jl. Tumenggung Surapati No. 83\r\nKel. Melayu", 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 18:59:22', 'updated_at' => '2026-06-02 18:59:22'],
        ['id' => 56, 'npsn' => '30200973', 'nama_kepala_sekolah' => 'Maslan', 'no_wa_kepala_sekolah' => '6282150232374', 'nama_customer' => 'SMP NEGERI 1 MUARA TEWEH', 'no_wa' => '6282150232374', 'alamat' => 'Jl. A. Yani No. 44 Muara Teweh', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 19:00:11', 'updated_at' => '2026-06-02 19:00:11'],
        ['id' => 57, 'npsn' => '69857735', 'nama_kepala_sekolah' => 'Subakir', 'no_wa_kepala_sekolah' => '6285348481684', 'nama_customer' => 'SMP NEGERI 10 MUARA TEWEH', 'no_wa' => '6285348481684', 'alamat' => "JL. WONOREJO MARGORUKUN RT\r\n29 MUARA TEWEH", 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 19:00:59', 'updated_at' => '2026-06-02 19:00:59'],
        ['id' => 58, 'npsn' => '30200952', 'nama_kepala_sekolah' => 'Rijali Hasbi', 'no_wa_kepala_sekolah' => '6281251596559', 'nama_customer' => 'SMP NEGERI 11 MUARA TEWEH', 'no_wa' => '6281251596559', 'alamat' => 'Jl. Manunggal XI', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 19:02:03', 'updated_at' => '2026-06-02 19:02:03'],
        ['id' => 59, 'npsn' => '30203958', 'nama_kepala_sekolah' => 'Hanil', 'no_wa_kepala_sekolah' => '6285246276553', 'nama_customer' => 'SMP NEGERI 2 MUARA TEWEH', 'no_wa' => '6285246276553', 'alamat' => 'Jl. Tumenggung Surapati No. 45', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 19:02:55', 'updated_at' => '2026-06-02 19:02:55'],
        ['id' => 60, 'npsn' => '30200966', 'nama_kepala_sekolah' => 'Baldut', 'no_wa_kepala_sekolah' => '6282352188987', 'nama_customer' => 'SMP NEGERI 4 MUARA TEWEH', 'no_wa' => '6282352188987', 'alamat' => 'Jl. Padat Karya', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 19:03:46', 'updated_at' => '2026-06-02 19:03:46'],
        ['id' => 61, 'npsn' => '30200950', 'nama_kepala_sekolah' => 'Mahfut', 'no_wa_kepala_sekolah' => '6285350002777', 'nama_customer' => 'SMP NEGERI 7 MUARA TEWEH', 'no_wa' => '6285350002777', 'alamat' => "Jl. Muara Teweh - Puruk Cahu Km.\r\n52 Sei Rahayu", 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 19:04:35', 'updated_at' => '2026-06-02 19:04:35'],
        ['id' => 62, 'npsn' => '69822492', 'nama_kepala_sekolah' => 'Awandis', 'no_wa_kepala_sekolah' => '6282153719377', 'nama_customer' => 'SMP NEGERI SATAP 1 MUARA TEWEH', 'no_wa' => '6282153719377', 'alamat' => 'Jl. Kartini Desa Sei Rahayu I Km.38', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 19:05:21', 'updated_at' => '2026-06-02 19:05:21'],
        ['id' => 63, 'npsn' => '30200951', 'nama_kepala_sekolah' => 'Norita Gultom', 'no_wa_kepala_sekolah' => '6281350063191', 'nama_customer' => 'SMP SANTA MARIA', 'no_wa' => '6281350063191', 'alamat' => 'Jl. Jendral Sudirman No. 33', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 19:06:23', 'updated_at' => '2026-06-02 19:06:23'],
        ['id' => 64, 'npsn' => '69901677', 'nama_kepala_sekolah' => 'Alori Lena', 'no_wa_kepala_sekolah' => '6282250377123', 'nama_customer' => 'SMPN SATU ATAP 2 MUARA TEWEH', 'no_wa' => '6282250377123', 'alamat' => 'Dusun Parangkampeng', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-02 19:07:14', 'updated_at' => '2026-06-02 19:07:14'],
        ['id' => 65, 'npsn' => '30200972', 'nama_kepala_sekolah' => 'Ipi Hadi', 'no_wa_kepala_sekolah' => '6281351857155', 'nama_customer' => 'SMP NEGERI 1 TEWEH TIMUR', 'no_wa' => '6281351857155', 'alamat' => 'Jl. Tujuh-tujuh No. 22', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 311, 'created_at' => '2026-06-02 19:08:06', 'updated_at' => '2026-06-02 19:08:06'],
        ['id' => 66, 'npsn' => '30203963', 'nama_kepala_sekolah' => 'Sukardi', 'no_wa_kepala_sekolah' => '6285248758925', 'nama_customer' => 'SMP NEGERI 2 TEWEH TIMUR', 'no_wa' => '6285248758925', 'alamat' => 'Jl. Pelajar', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 311, 'created_at' => '2026-06-02 19:08:49', 'updated_at' => '2026-06-02 19:08:49'],
        ['id' => 67, 'npsn' => '69978797', 'nama_kepala_sekolah' => 'Mawardi-PLT', 'no_wa_kepala_sekolah' => '620081345618433', 'nama_customer' => 'SMKN 2 GUNUNG TIMANG', 'no_wa' => '620081345618433', 'alamat' => 'JLN. KANDUI MUARA TEWEH KM. 07', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 309, 'created_at' => '2026-06-03 18:51:16', 'updated_at' => '2026-06-03 18:52:07'],
        ['id' => 68, 'npsn' => '30209028', 'nama_kepala_sekolah' => 'H. MAHLIL RIDUAN, M. Pd.', 'no_wa_kepala_sekolah' => '085345487887', 'nama_customer' => 'MTsN BARITO UTARA', 'no_wa' => '6285345487887', 'alamat' => 'JL. A. YANI (SAMPING RUJAB WAKIL BUPATI), KEL. LANJAS', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-09 17:31:49', 'updated_at' => '2026-06-09 17:31:49'],
        ['id' => 69, 'npsn' => '30209030', 'nama_kepala_sekolah' => 'ZULKIFLI, S. Pd. I.', 'no_wa_kepala_sekolah' => '081250415822', 'nama_customer' => 'MTsS ISTIQOMAH', 'no_wa' => '6281250415822', 'alamat' => 'JL. IMAM BONJOL NO. 40-48 KOMP. MASJID RAYA SHIROTHOL MUSTAQYM, KEL. MELAYU', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-09 18:46:10', 'updated_at' => '2026-06-09 18:46:11'],
        ['id' => 70, 'npsn' => '30209031', 'nama_kepala_sekolah' => 'NURROHMATIN, S. Pd. I.', 'no_wa_kepala_sekolah' => '085246013040', 'nama_customer' => 'MTsS SABILAL MUHTADIN', 'no_wa' => '6285246013040', 'alamat' => 'DESA RIMBA SARI, KEL. RIMBA SARI', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-09 18:47:19', 'updated_at' => '2026-06-09 18:47:19'],
        ['id' => 71, 'npsn' => '30209026', 'nama_kepala_sekolah' => 'LILIHARYANTO, S. Pd.', 'no_wa_kepala_sekolah' => '081250852299', 'nama_customer' => 'MTsS NU MUARA LAHEI', 'no_wa' => '6281250852299', 'alamat' => 'JL. PADAT KARYA NO. 33 RT. 07, KEL. LAHEI II', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 313, 'created_at' => '2026-06-09 18:48:26', 'updated_at' => '2026-06-09 18:48:26'],
        ['id' => 72, 'npsn' => '69822467', 'nama_kepala_sekolah' => 'Hj. KARTASIAH, S. Pd. I.', 'no_wa_kepala_sekolah' => '082153105688', 'nama_customer' => 'MTsS AL-AMIN', 'no_wa' => '6282153105688', 'alamat' => 'JL. NEGARA MUARA TEWEH - BANJARMASIN KM. 27, KEL. SIKUI', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 314, 'created_at' => '2026-06-09 18:49:40', 'updated_at' => '2026-06-09 18:49:40'],
        ['id' => 73, 'npsn' => '30112207', 'nama_kepala_sekolah' => 'SETIA RAHMAN, S. Pd.', 'no_wa_kepala_sekolah' => '085249355639', 'nama_customer' => 'MAN BARITO UTARA', 'no_wa' => '6285249355639', 'alamat' => 'JL. RAJAWALI NO. 7, KEL. MELAYU', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-09 18:50:56', 'updated_at' => '2026-06-09 18:50:56'],
        ['id' => 74, 'npsn' => '69941820', 'nama_kepala_sekolah' => 'JONI HARDI, S. Pd.', 'no_wa_kepala_sekolah' => '085230558815', 'nama_customer' => 'MAS ARRAHMAN', 'no_wa' => '6285230558815', 'alamat' => 'JL. PADAT KARYA RT. 07, KEL. LAHEI II', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 313, 'created_at' => '2026-06-09 18:52:11', 'updated_at' => '2026-06-09 18:52:11'],
        ['id' => 75, 'npsn' => '-', 'nama_kepala_sekolah' => 'Rina Candrayanti W, S.Pd.I', 'no_wa_kepala_sekolah' => '082153260086', 'nama_customer' => 'SKHN 1 LAHEI', 'no_wa' => '6285750838463', 'alamat' => 'Jl. Padat Karya RT. 07 kel. Lahei II', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 313, 'created_at' => '2026-06-17 00:04:06', 'updated_at' => '2026-06-27 05:01:53'],
        ['id' => 76, 'npsn' => '-', 'nama_kepala_sekolah' => 'HJ YAYUK MURNIAWAN S.Pd.I,M.Pd', 'no_wa_kepala_sekolah' => '081253219735', 'nama_customer' => 'SKHN 1 MUARA TEWEH', 'no_wa' => '6282254093552', 'alamat' => 'JLN PANTI AJAR 5', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-17 00:05:04', 'updated_at' => '2026-06-27 05:00:40'],
        ['id' => 77, 'npsn' => '-', 'nama_kepala_sekolah' => 'Dedi Siswanto', 'no_wa_kepala_sekolah' => '082150552519', 'nama_customer' => 'Ponpes Istiqomah Muara Teweh', 'no_wa' => '6285654222931', 'alamat' => 'Jl. Imam Bonjol komplek Masjid Raya Shirathal Musthaqym', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 312, 'created_at' => '2026-06-26 08:43:53', 'updated_at' => '2026-06-26 08:43:53'],
        ['id' => 78, 'npsn' => '-', 'nama_kepala_sekolah' => 'KH. Rusmadi, LC.', 'no_wa_kepala_sekolah' => '085249005096', 'nama_customer' => 'Pondok Pesantren Yasin', 'no_wa' => '6285249005096', 'alamat' => 'L. Negara (Muara Teweh Banjarmasin) Simpang Nongo, KM. 04. Kel. Jingah', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 314, 'created_at' => '2026-06-27 04:18:06', 'updated_at' => '2026-06-27 04:18:06'],
        ['id' => 79, 'npsn' => '-', 'nama_kepala_sekolah' => 'H. Selamat, S.Ag', 'no_wa_kepala_sekolah' => '082142145665', 'nama_customer' => 'Pondok Pesantren Ar-Rahmaniah', 'no_wa' => '6282142145665', 'alamat' => 'Jl. Lahei-Muara Bakah RT. 7 Kelurahan Lahei I', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 313, 'created_at' => '2026-06-27 04:20:08', 'updated_at' => '2026-06-27 04:20:08'],
        ['id' => 80, 'npsn' => '-', 'nama_kepala_sekolah' => '-', 'no_wa_kepala_sekolah' => '081383105163', 'nama_customer' => 'Pondok Pesantren Nurur Rahman', 'no_wa' => '6281383105163', 'alamat' => 'Baru Raya I', 'provinsi_id' => 3, 'kota_id' => 28, 'kecamatan_id' => 309, 'created_at' => '2026-06-27 04:25:10', 'updated_at' => '2026-06-27 22:03:03'],
    ];

    public function run(): void
    {
        $this->terapkan(filter_var(env('SEEDER_DRY_RUN', false), FILTER_VALIDATE_BOOLEAN));
    }

    /**
     * Masukkan sekolah yang belum ada dengan id aslinya. Sekolah yang sudah ada dilewati,
     * jadi aman dijalankan ulang.
     */
    public function terapkan(bool $dryRun = false): void
    {
        foreach (['customers', 'provinsis', 'kotas', 'kecamatans'] as $tabel) {
            if (! Schema::hasTable($tabel)) {
                $this->lapor('warn', 'Tabel ' . $tabel . ' belum ada, sekolah Barito Utara dilewati.');

                return;
            }
        }

        $wilayah = $this->petaWilayah();
        if ($wilayah === null) {
            return;
        }

        $sekolah = collect(self::SEKOLAH)->keyBy('id');
        $sudahAda = DB::table('customers')->orderBy('id')->get(['id', 'nama_customer']);
        $baru = $sekolah->except($sudahAda->pluck('id')->all());
        if ($baru->isEmpty()) {
            $this->lapor('info', 'Semua ' . $sekolah->count() . ' sekolah Barito Utara sudah ada, tidak ada yang diubah.');

            return;
        }

        // Termasuk yang sudah dihapus (soft delete): id-nya tetap terpakai.
        $lain = $sudahAda->reject(fn (object $row) => $this->namaSama($sekolah->get($row->id)['nama_customer'] ?? null, $row->nama_customer));
        if ($lain->isNotEmpty()) {
            $this->lapor('warn', sprintf(
                'Tabel customers sudah berisi %d sekolah lain (misalnya %s). Sekolah Barito Utara tidak dimasukkan supaya id-nya tidak bentrok; tidak ada yang diubah.',
                $lain->count(),
                $lain->take(3)->map(fn (object $row) => 'id ' . $row->id . ' ' . $row->nama_customer)->implode(', ')
            ));

            return;
        }

        $userId = DB::table('users')->where('id', self::USER_ID)->exists() ? self::USER_ID : null;
        $baris = $baru->map(fn (array $s) => [
            ...$s,
            'provinsi_id' => $wilayah['provinsi_id'][$s['provinsi_id']],
            'kota_id' => $wilayah['kota_id'][$s['kota_id']],
            'kecamatan_id' => $wilayah['kecamatan_id'][$s['kecamatan_id']],
            'created_by' => $userId,
            'last_updated_by' => $userId,
            'deleted_by' => isset($s['deleted_at']) ? $userId : null,
            'deleted_at' => $s['deleted_at'] ?? null,
        ])->values();

        DB::beginTransaction();
        try {
            $this->dalamZonaUtc(fn () => DB::table('customers')->insert($baris->all()));
            $this->catatAudit($baris);
            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        $this->lapor('info', sprintf(
            '%s %d sekolah Barito Utara (id %d-%d)%s.',
            $dryRun ? 'DRY RUN, dibatalkan:' : 'Dimasukkan',
            $baris->count(),
            $baris->min('id'),
            $baris->max('id'),
            $sudahAda->isEmpty() ? '' : ', ' . $sudahAda->count() . ' sudah ada sebelumnya'
        ));
    }

    /**
     * Batalkan terapkan(): hapus sekolah yang dimasukkan seeder ini, kecuali yang sudah
     * dipakai order, sorting, surat jalan, akun, atau data siswa.
     */
    public function batalkan(): void
    {
        if (! Schema::hasTable('audits') || ! Schema::hasTable('customers')) {
            return;
        }

        $ids = DB::table('audits')
            ->where('tags', self::PENANDA)
            ->where('auditable_type', Customer::class)
            ->pluck('auditable_id')
            ->map(fn ($id) => (int) $id);
        if ($ids->isEmpty()) {
            return;
        }

        $dipakai = collect(self::DIPAKAI_DI)
            ->filter(fn (array $kolom) => Schema::hasTable($kolom[0]) && Schema::hasColumn($kolom[0], $kolom[1]))
            ->flatMap(fn (array $kolom) => DB::table($kolom[0])->whereIn($kolom[1], $ids)->distinct()->pluck($kolom[1]))
            ->map(fn ($id) => (int) $id)
            ->unique();
        $hapus = $ids->diff($dipakai)->values();

        DB::transaction(function () use ($hapus) {
            DB::table('customers')->whereIn('id', $hapus)->delete();
            DB::table('audits')
                ->where('tags', self::PENANDA)
                ->where('auditable_type', Customer::class)
                ->whereIn('auditable_id', $hapus)
                ->delete();
        });

        if ($dipakai->isNotEmpty()) {
            $this->lapor('warn', $dipakai->count() . ' sekolah Barito Utara tidak dihapus karena sudah dipakai (id ' . $dipakai->sort()->implode(', ') . ').');
        }
    }

    /**
     * @return array<string, array<int, int>>|null kolom => [id asal => id di database ini],
     *                                             null bila ada wilayah yang belum ada
     */
    private function petaWilayah(): ?array
    {
        $peta = [];
        foreach (self::WILAYAH as $kolom => [$tabel, $kolomKode, $kodePerId]) {
            $idPerKode = DB::table($tabel)
                ->whereIn($kolomKode, $kodePerId)
                ->whereNull('deleted_at')
                ->orderByDesc('id')
                ->pluck('id', $kolomKode);

            foreach ($kodePerId as $idAsal => $kode) {
                if (! isset($idPerKode[$kode])) {
                    $this->lapor('warn', 'Wilayah ' . $tabel . ' kode ' . $kode . ' belum ada, sekolah Barito Utara dilewati. '
                        . 'Isi data wilayah dulu, lalu jalankan: php artisan db:seed --class=SekolahBaritoUtaraSeeder');

                    return null;
                }
                $peta[$kolom][$idAsal] = (int) $idPerKode[$kode];
            }
        }

        return $peta;
    }

    /**
     * Audit otomatis mati di console, jadi tiap sekolah yang dimasukkan dicatat sendiri.
     *
     * @param  Collection<int, array<string, mixed>>  $baris
     */
    private function catatAudit(Collection $baris): void
    {
        if (! Schema::hasTable('audits')) {
            return;
        }

        $penggunaId = User::where('email', 'superadmin@superadmin.com')->value('id') ?? User::min('id');
        $waktu = now();

        DB::table('audits')->insert($baris->map(fn (array $row) => [
            'user_type' => $penggunaId ? User::class : null,
            'user_id' => $penggunaId,
            'event' => 'created',
            'auditable_type' => Customer::class,
            'auditable_id' => $row['id'],
            'old_values' => '[]',
            'new_values' => json_encode(Arr::except($row, ['id'])),
            'url' => 'console',
            'tags' => self::PENANDA,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ])->all());
    }

    /**
     * Jam di SEKOLAH ditulis dalam UTC. Selama menyisipkan, sesi database dipindah ke zona
     * itu supaya hasilnya sama persis dengan mengimport dump-nya.
     */
    private function dalamZonaUtc(callable $aksi): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $aksi();

            return;
        }

        $zonaLama = DB::selectOne('SELECT @@session.time_zone AS zona')->zona;
        DB::statement("SET time_zone = '+00:00'");
        try {
            $aksi();
        } finally {
            DB::statement('SET time_zone = ' . DB::getPdo()->quote($zonaLama));
        }
    }

    private function namaSama(?string $a, ?string $b): bool
    {
        return $a !== null && $b !== null && mb_strtolower(trim($a)) === mb_strtolower(trim($b));
    }

    /** Dari migration tidak ada command, jadi pesannya ditulis langsung ke layar php artisan migrate. */
    private function lapor(string $jenis, string $pesan): void
    {
        if ($this->command) {
            $jenis === 'warn' ? $this->command->warn($pesan) : $this->command->info($pesan);

            return;
        }

        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            (new ConsoleOutput)->writeln(PHP_EOL . '  ' . $pesan);
        }
    }
}
