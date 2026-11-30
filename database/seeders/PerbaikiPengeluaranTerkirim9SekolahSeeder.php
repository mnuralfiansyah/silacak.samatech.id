<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\Customer;
use App\Models\Pengeluaran;
use App\Models\PengeluaranBarang;
use App\Models\ReportStokPosView;
use App\Models\StokBarang;
use App\Models\SuratJalanCustomer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Menyamakan qty pengeluaran barang pada surat jalan 9 sekolah dengan kolom TERKIRIM
 * pada file "9 sekolah - revisi.xlsx".
 *
 * Sebelumnya qty pengeluaran ditulis sebesar qty PO, padahal sebagian barang belum
 * dikirim. Seeder ini menurunkan qty yang kelebihan, menghapus baris yang sebenarnya
 * tidak terkirim, dan mengembalikan selisihnya ke kartu stok supaya stok gudang benar.
 *
 * Data revisinya ditanam sebagai array di konstanta DATA_SEKOLAH, jadi seeder ini
 * tidak butuh file Excel maupun JSON apa pun saat dijalankan di server.
 *
 * php artisan db:seed --class=PerbaikiPengeluaranTerkirim9SekolahSeeder
 * SEEDER_DRY_RUN=true php artisan db:seed --class=PerbaikiPengeluaranTerkirim9SekolahSeeder
 */
class PerbaikiPengeluaranTerkirim9SekolahSeeder extends Seeder
{
    /**
     * Angka TERKIRIM hasil ekstraksi dari "9 sekolah - revisi.xlsx".
     * Ditanam langsung di sini supaya seeder tetap jalan di server
     * walaupun file Excel/JSON-nya tidak ikut ter-upload.
     *
     * Bentuk tiap sekolah : [label excel, customer_id, nama customer, daftar barang]
     * Bentuk tiap barang  : [nama barang, qty po, qty terkirim]
     */
    private const DATA_SEKOLAH = [
        // SMKS MEDIKA SAMARINDA - PO 2952, terkirim 2584, kurang 368
        ['SMKS MEDIKA SAMARINDA', 160, 'SMKS Medika Samarinda', [
            ['BAJU SMK - PENDEK - UK. XS', 1, 1],
            ['BAJU SMK - PENDEK - UK. S', 6, 6],
            ['BAJU SMK - PENDEK - UK. M', 45, 45],
            ['BAJU SMK - PENDEK - UK. L', 46, 46],
            ['BAJU SMK - PENDEK - UK. XL', 31, 31],
            ['BAJU SMK - PENDEK - UK. XXL', 3, 3],
            ['BAJU SMK - PENDEK - UK. 3XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 4XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 5XL', 0, 0],
            ['BAJU SMK - PANJANG - UK. XS', 3, 0],
            ['BAJU SMK - PANJANG - UK. S', 14, 0],
            ['BAJU SMK - PANJANG - UK. M', 99, 0],
            ['BAJU SMK - PANJANG - UK. L', 72, 72],
            ['BAJU SMK - PANJANG - UK. XL', 34, 0],
            ['BAJU SMK - PANJANG - UK. XXL', 9, 9],
            ['BAJU SMK - PANJANG - UK. 3XL', 5, 5],
            ['BAJU SMK - PANJANG - UK. 4XL', 0, 0],
            ['BAJU SMK - PANJANG - UK. 5XL', 1, 1],
            ['CELANA SMK - PANJANG - UK. XS', 0, 0],
            ['CELANA SMK - PANJANG - UK. S', 2, 2],
            ['CELANA SMK - PANJANG - UK. M', 38, 38],
            ['CELANA SMK - PANJANG - UK. L', 82, 0],
            ['CELANA SMK - PANJANG - UK. XL', 36, 0],
            ['CELANA SMK - PANJANG - UK. XXL', 9, 9],
            ['CELANA SMK - PANJANG - UK. 3XL', 0, 0],
            ['CELANA SMK - PANJANG - UK. 4XL', 1, 1],
            ['CELANA SMK - PANJANG - UK. 5XL', 0, 0],
            ['ROK SMK - PANJANG - UK. XS', 4, 0],
            ['ROK SMK - PANJANG - UK. S', 18, 18],
            ['ROK SMK - PANJANG - UK. M', 82, 0],
            ['ROK SMK - PANJANG - UK. L', 48, 48],
            ['ROK SMK - PANJANG - UK. XL', 23, 23],
            ['ROK SMK - PANJANG - UK. XXL', 8, 0],
            ['ROK SMK - PANJANG - UK. 3XL', 1, 0],
            ['ROK SMK - PANJANG - UK. 4XL', 1, 0],
            ['ROK SMK - PANJANG - UK. 5XL', 0, 0],
            ['ROK SMK - PENDEK - UK. XS', 0, 0],
            ['ROK SMK - PENDEK - UK. S', 4, 0],
            ['ROK SMK - PENDEK - UK. M', 8, 8],
            ['ROK SMK - PENDEK - UK. L', 1, 1],
            ['ROK SMK - PENDEK - UK. XL', 3, 3],
            ['ROK SMK - PENDEK - UK. XXL', 0, 0],
            ['ROK SMK - PENDEK - UK. 3XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 4XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 5XL', 0, 0],
            ['SEPATU - UK. 37', 41, 41],
            ['SEPATU - UK. 38', 60, 60],
            ['SEPATU - UK. 39', 82, 82],
            ['SEPATU - UK. 40', 79, 79],
            ['SEPATU - UK. 41', 45, 45],
            ['SEPATU - UK. 42', 34, 34],
            ['SEPATU - UK. 43', 18, 18],
            ['SEPATU - UK. 44', 9, 9],
            ['SEPATU - UK. 45', 1, 1],
            ['TAS SEKOLAH', 369, 369],
            ['DASI SMK', 369, 369],
            ['TOPI SMK', 257, 257],
            ['JILBAB SMK', 112, 112],
            ['SABUK SMK', 369, 369],
            ['KAOS KAKI SMK', 369, 369],
        ]],
        // SMKN 20 SAMARINDA - PO 3152, terkirim 2775, kurang 377
        ['SMKN 20 SAMARINDA', 56, 'SMK Negeri 20 Samarinda', [
            ['BAJU SMK - PENDEK - UK. XS', 0, 0],
            ['BAJU SMK - PENDEK - UK. S', 0, 0],
            ['BAJU SMK - PENDEK - UK. M', 0, 0],
            ['BAJU SMK - PENDEK - UK. L', 0, 0],
            ['BAJU SMK - PENDEK - UK. XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. XXL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 3XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 4XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 5XL', 0, 0],
            ['BAJU SMK - PANJANG - UK. XS', 6, 0],
            ['BAJU SMK - PANJANG - UK. S', 16, 0],
            ['BAJU SMK - PANJANG - UK. M', 92, 0],
            ['BAJU SMK - PANJANG - UK. L', 162, 162],
            ['BAJU SMK - PANJANG - UK. XL', 85, 0],
            ['BAJU SMK - PANJANG - UK. XXL', 20, 20],
            ['BAJU SMK - PANJANG - UK. 3XL', 6, 6],
            ['BAJU SMK - PANJANG - UK. 4XL', 4, 4],
            ['BAJU SMK - PANJANG - UK. 5XL', 3, 3],
            ['CELANA SMK - PANJANG - UK. XS', 3, 3],
            ['CELANA SMK - PANJANG - UK. S', 8, 8],
            ['CELANA SMK - PANJANG - UK. M', 41, 41],
            ['CELANA SMK - PANJANG - UK. L', 99, 0],
            ['CELANA SMK - PANJANG - UK. XL', 60, 0],
            ['CELANA SMK - PANJANG - UK. XXL', 17, 17],
            ['CELANA SMK - PANJANG - UK. 3XL', 5, 5],
            ['CELANA SMK - PANJANG - UK. 4XL', 1, 1],
            ['CELANA SMK - PANJANG - UK. 5XL', 4, 4],
            ['ROK SMK - PANJANG - UK. XS', 3, 3],
            ['ROK SMK - PANJANG - UK. S', 12, 12],
            ['ROK SMK - PANJANG - UK. M', 38, 33],
            ['ROK SMK - PANJANG - UK. L', 47, 47],
            ['ROK SMK - PANJANG - UK. XL', 43, 43],
            ['ROK SMK - PANJANG - UK. XXL', 6, 5],
            ['ROK SMK - PANJANG - UK. 3XL', 4, 0],
            ['ROK SMK - PANJANG - UK. 4XL', 2, 0],
            ['ROK SMK - PANJANG - UK. 5XL', 1, 0],
            ['ROK SMK - PENDEK - UK. XS', 0, 0],
            ['ROK SMK - PENDEK - UK. S', 0, 0],
            ['ROK SMK - PENDEK - UK. M', 0, 0],
            ['ROK SMK - PENDEK - UK. L', 0, 0],
            ['ROK SMK - PENDEK - UK. XL', 0, 0],
            ['ROK SMK - PENDEK - UK. XXL', 0, 0],
            ['ROK SMK - PENDEK - UK. 3XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 4XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 5XL', 0, 0],
            ['SEPATU - UK. 37', 24, 24],
            ['SEPATU - UK. 38', 38, 38],
            ['SEPATU - UK. 39', 58, 58],
            ['SEPATU - UK. 40', 84, 84],
            ['SEPATU - UK. 41', 77, 77],
            ['SEPATU - UK. 42', 67, 67],
            ['SEPATU - UK. 43', 29, 29],
            ['SEPATU - UK. 44', 11, 11],
            ['SEPATU - UK. 45', 6, 6],
            ['TAS SEKOLAH', 394, 394],
            ['DASI SMK', 394, 394],
            ['TOPI SMK', 251, 251],
            ['JILBAB SMK', 143, 137],
            ['SABUK SMK', 394, 394],
            ['KAOS KAKI SMK', 394, 394],
        ]],
        // SMKN 2 SAMARINDA - PO 4496, terkirim 3834, kurang 662
        ['SMKN 2 SAMARINDA', 52, 'SMK Negeri 2 Samarinda', [
            ['BAJU SMK - PENDEK - UK. XS', 0, 0],
            ['BAJU SMK - PENDEK - UK. S', 0, 0],
            ['BAJU SMK - PENDEK - UK. M', 0, 0],
            ['BAJU SMK - PENDEK - UK. L', 1, 1],
            ['BAJU SMK - PENDEK - UK. XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. XXL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 3XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 4XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 5XL', 0, 0],
            ['BAJU SMK - PANJANG - UK. XS', 0, 0],
            ['BAJU SMK - PANJANG - UK. S', 2, 0],
            ['BAJU SMK - PANJANG - UK. M', 80, 0],
            ['BAJU SMK - PANJANG - UK. L', 196, 196],
            ['BAJU SMK - PANJANG - UK. XL', 168, 0],
            ['BAJU SMK - PANJANG - UK. XXL', 70, 70],
            ['BAJU SMK - PANJANG - UK. 3XL', 32, 32],
            ['BAJU SMK - PANJANG - UK. 4XL', 8, 8],
            ['BAJU SMK - PANJANG - UK. 5XL', 5, 5],
            ['CELANA SMK - PANJANG - UK. XS', 0, 0],
            ['CELANA SMK - PANJANG - UK. S', 3, 3],
            ['CELANA SMK - PANJANG - UK. M', 68, 68],
            ['CELANA SMK - PANJANG - UK. L', 182, 0],
            ['CELANA SMK - PANJANG - UK. XL', 162, 0],
            ['CELANA SMK - PANJANG - UK. XXL', 62, 62],
            ['CELANA SMK - PANJANG - UK. 3XL', 23, 23],
            ['CELANA SMK - PANJANG - UK. 4XL', 8, 8],
            ['CELANA SMK - PANJANG - UK. 5XL', 5, 5],
            ['ROK SMK - PANJANG - UK. XS', 0, 0],
            ['ROK SMK - PANJANG - UK. S', 2, 2],
            ['ROK SMK - PANJANG - UK. M', 15, 0],
            ['ROK SMK - PANJANG - UK. L', 14, 14],
            ['ROK SMK - PANJANG - UK. XL', 9, 9],
            ['ROK SMK - PANJANG - UK. XXL', 2, 0],
            ['ROK SMK - PANJANG - UK. 3XL', 6, 0],
            ['ROK SMK - PANJANG - UK. 4XL', 0, 0],
            ['ROK SMK - PANJANG - UK. 5XL', 0, 0],
            ['ROK SMK - PENDEK - UK. XS', 0, 0],
            ['ROK SMK - PENDEK - UK. S', 0, 0],
            ['ROK SMK - PENDEK - UK. M', 0, 0],
            ['ROK SMK - PENDEK - UK. L', 1, 1],
            ['ROK SMK - PENDEK - UK. XL', 0, 0],
            ['ROK SMK - PENDEK - UK. XXL', 0, 0],
            ['ROK SMK - PENDEK - UK. 3XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 4XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 5XL', 0, 0],
            ['SEPATU - UK. 37', 0, 0],
            ['SEPATU - UK. 38', 28, 28],
            ['SEPATU - UK. 39', 42, 42],
            ['SEPATU - UK. 40', 96, 96],
            ['SEPATU - UK. 41', 101, 101],
            ['SEPATU - UK. 42', 129, 129],
            ['SEPATU - UK. 43', 110, 110],
            ['SEPATU - UK. 44', 56, 56],
            ['SEPATU - UK. 45', 0, 0],
            ['TAS SEKOLAH', 562, 562],
            ['DASI SMK', 562, 562],
            ['TOPI SMK', 517, 517],
            ['JILBAB SMK', 45, 0],
            ['SABUK SMK', 562, 562],
            ['KAOS KAKI SMK', 562, 562],
        ]],
        // SMKN 4 SAMARINDA - PO 2568, terkirim 1981, kurang 587
        ['SMKN 4 SAMARINDA', 61, 'SMK Negeri 4 Samarinda', [
            ['BAJU SMK - PENDEK - UK. XS', 0, 0],
            ['BAJU SMK - PENDEK - UK. S', 0, 0],
            ['BAJU SMK - PENDEK - UK. M', 0, 0],
            ['BAJU SMK - PENDEK - UK. L', 0, 0],
            ['BAJU SMK - PENDEK - UK. XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. XXL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 3XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 4XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 5XL', 0, 0],
            ['BAJU SMK - PANJANG - UK. XS', 0, 0],
            ['BAJU SMK - PANJANG - UK. S', 3, 0],
            ['BAJU SMK - PANJANG - UK. M', 101, 0],
            ['BAJU SMK - PANJANG - UK. L', 136, 136],
            ['BAJU SMK - PANJANG - UK. XL', 51, 0],
            ['BAJU SMK - PANJANG - UK. XXL', 22, 0],
            ['BAJU SMK - PANJANG - UK. 3XL', 5, 5],
            ['BAJU SMK - PANJANG - UK. 4XL', 0, 0],
            ['BAJU SMK - PANJANG - UK. 5XL', 3, 3],
            ['CELANA SMK - PANJANG - UK. XS', 0, 0],
            ['CELANA SMK - PANJANG - UK. S', 0, 0],
            ['CELANA SMK - PANJANG - UK. M', 33, 33],
            ['CELANA SMK - PANJANG - UK. L', 73, 0],
            ['CELANA SMK - PANJANG - UK. XL', 27, 0],
            ['CELANA SMK - PANJANG - UK. XXL', 10, 10],
            ['CELANA SMK - PANJANG - UK. 3XL', 3, 3],
            ['CELANA SMK - PANJANG - UK. 4XL', 0, 0],
            ['CELANA SMK - PANJANG - UK. 5XL', 3, 3],
            ['ROK SMK - PANJANG - UK. XS', 0, 0],
            ['ROK SMK - PANJANG - UK. S', 3, 3],
            ['ROK SMK - PANJANG - UK. M', 68, 0],
            ['ROK SMK - PANJANG - UK. L', 63, 0],
            ['ROK SMK - PANJANG - UK. XL', 24, 24],
            ['ROK SMK - PANJANG - UK. XXL', 12, 0],
            ['ROK SMK - PANJANG - UK. 3XL', 2, 0],
            ['ROK SMK - PANJANG - UK. 4XL', 0, 0],
            ['ROK SMK - PANJANG - UK. 5XL', 0, 0],
            ['ROK SMK - PENDEK - UK. XS', 0, 0],
            ['ROK SMK - PENDEK - UK. S', 0, 0],
            ['ROK SMK - PENDEK - UK. M', 0, 0],
            ['ROK SMK - PENDEK - UK. L', 0, 0],
            ['ROK SMK - PENDEK - UK. XL', 0, 0],
            ['ROK SMK - PENDEK - UK. XXL', 0, 0],
            ['ROK SMK - PENDEK - UK. 3XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 4XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 5XL', 0, 0],
            ['SEPATU - UK. 37', 0, 0],
            ['SEPATU - UK. 38', 77, 77],
            ['SEPATU - UK. 39', 61, 61],
            ['SEPATU - UK. 40', 63, 63],
            ['SEPATU - UK. 41', 47, 47],
            ['SEPATU - UK. 42', 26, 26],
            ['SEPATU - UK. 43', 27, 27],
            ['SEPATU - UK. 44', 15, 15],
            ['SEPATU - UK. 45', 5, 5],
            ['TAS SEKOLAH', 321, 321],
            ['DASI SMK', 321, 321],
            ['TOPI SMK', 156, 156],
            ['JILBAB SMK', 165, 0],
            ['SABUK SMK', 321, 321],
            ['KAOS KAKI SMK', 321, 321],
        ]],
        // SMKN 15 SAMARINDA - PO 4080, terkirim 3641, kurang 439
        ['SMKN 15 SAMARINDA', 47, 'SMK Negeri 15 Samarinda', [
            ['BAJU SMK - PENDEK - UK. XS', 0, 0],
            ['BAJU SMK - PENDEK - UK. S', 0, 0],
            ['BAJU SMK - PENDEK - UK. M', 0, 0],
            ['BAJU SMK - PENDEK - UK. L', 0, 0],
            ['BAJU SMK - PENDEK - UK. XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. XXL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 3XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 4XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 5XL', 0, 0],
            ['BAJU SMK - PANJANG - UK. XS', 0, 0],
            ['BAJU SMK - PANJANG - UK. S', 7, 0],
            ['BAJU SMK - PANJANG - UK. M', 107, 107],
            ['BAJU SMK - PANJANG - UK. L', 211, 211],
            ['BAJU SMK - PANJANG - UK. XL', 129, 0],
            ['BAJU SMK - PANJANG - UK. XXL', 35, 35],
            ['BAJU SMK - PANJANG - UK. 3XL', 19, 19],
            ['BAJU SMK - PANJANG - UK. 4XL', 2, 2],
            ['BAJU SMK - PANJANG - UK. 5XL', 0, 0],
            ['CELANA SMK - PANJANG - UK. XS', 0, 0],
            ['CELANA SMK - PANJANG - UK. S', 2, 0],
            ['CELANA SMK - PANJANG - UK. M', 40, 40],
            ['CELANA SMK - PANJANG - UK. L', 123, 0],
            ['CELANA SMK - PANJANG - UK. XL', 92, 2],
            ['CELANA SMK - PANJANG - UK. XXL', 27, 27],
            ['CELANA SMK - PANJANG - UK. 3XL', 15, 15],
            ['CELANA SMK - PANJANG - UK. 4XL', 2, 2],
            ['CELANA SMK - PANJANG - UK. 5XL', 0, 0],
            ['ROK SMK - PANJANG - UK. XS', 0, 0],
            ['ROK SMK - PANJANG - UK. S', 5, 5],
            ['ROK SMK - PANJANG - UK. M', 67, 67],
            ['ROK SMK - PANJANG - UK. L', 88, 0],
            ['ROK SMK - PANJANG - UK. XL', 37, 37],
            ['ROK SMK - PANJANG - UK. XXL', 8, 8],
            ['ROK SMK - PANJANG - UK. 3XL', 4, 4],
            ['ROK SMK - PANJANG - UK. 4XL', 0, 0],
            ['ROK SMK - PANJANG - UK. 5XL', 0, 0],
            ['ROK SMK - PENDEK - UK. XS', 0, 0],
            ['ROK SMK - PENDEK - UK. S', 0, 0],
            ['ROK SMK - PENDEK - UK. M', 0, 0],
            ['ROK SMK - PENDEK - UK. L', 0, 0],
            ['ROK SMK - PENDEK - UK. XL', 0, 0],
            ['ROK SMK - PENDEK - UK. XXL', 0, 0],
            ['ROK SMK - PENDEK - UK. 3XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 4XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 5XL', 0, 0],
            ['SEPATU - UK. 37', 38, 38],
            ['SEPATU - UK. 38', 64, 64],
            ['SEPATU - UK. 39', 76, 76],
            ['SEPATU - UK. 40', 96, 96],
            ['SEPATU - UK. 41', 94, 94],
            ['SEPATU - UK. 42', 69, 69],
            ['SEPATU - UK. 43', 46, 46],
            ['SEPATU - UK. 44', 23, 23],
            ['SEPATU - UK. 45', 4, 4],
            ['TAS SEKOLAH', 510, 510],
            ['DASI SMK', 510, 510],
            ['TOPI SMK', 303, 303],
            ['JILBAB SMK', 207, 207],
            ['SABUK SMK', 510, 510],
            ['KAOS KAKI SMK', 510, 510],
        ]],
        // SMKS TI LABBAIKA - PO 1304, terkirim 652, kurang 652
        ['SMKS TI LABBAIKA', 197, 'SMKS TI Labbaika', [
            ['BAJU SMK - PENDEK - UK. XS', 0, 0],
            ['BAJU SMK - PENDEK - UK. S', 0, 0],
            ['BAJU SMK - PENDEK - UK. M', 3, 0],
            ['BAJU SMK - PENDEK - UK. L', 24, 0],
            ['BAJU SMK - PENDEK - UK. XL', 27, 0],
            ['BAJU SMK - PENDEK - UK. XXL', 11, 0],
            ['BAJU SMK - PENDEK - UK. 3XL', 3, 0],
            ['BAJU SMK - PENDEK - UK. 4XL', 4, 0],
            ['BAJU SMK - PENDEK - UK. 5XL', 0, 0],
            ['BAJU SMK - PANJANG - UK. XS', 0, 0],
            ['BAJU SMK - PANJANG - UK. S', 1, 0],
            ['BAJU SMK - PANJANG - UK. M', 28, 0],
            ['BAJU SMK - PANJANG - UK. L', 34, 0],
            ['BAJU SMK - PANJANG - UK. XL', 19, 0],
            ['BAJU SMK - PANJANG - UK. XXL', 4, 0],
            ['BAJU SMK - PANJANG - UK. 3XL', 3, 0],
            ['BAJU SMK - PANJANG - UK. 4XL', 2, 0],
            ['BAJU SMK - PANJANG - UK. 5XL', 0, 0],
            ['CELANA SMK - PANJANG - UK. XS', 0, 0],
            ['CELANA SMK - PANJANG - UK. S', 2, 0],
            ['CELANA SMK - PANJANG - UK. M', 4, 0],
            ['CELANA SMK - PANJANG - UK. L', 19, 0],
            ['CELANA SMK - PANJANG - UK. XL', 29, 0],
            ['CELANA SMK - PANJANG - UK. XXL', 12, 0],
            ['CELANA SMK - PANJANG - UK. 3XL', 4, 0],
            ['CELANA SMK - PANJANG - UK. 4XL', 4, 0],
            ['CELANA SMK - PANJANG - UK. 5XL', 0, 0],
            ['ROK SMK - PANJANG - UK. XS', 1, 0],
            ['ROK SMK - PANJANG - UK. S', 0, 0],
            ['ROK SMK - PANJANG - UK. M', 20, 0],
            ['ROK SMK - PANJANG - UK. L', 34, 0],
            ['ROK SMK - PANJANG - UK. XL', 22, 0],
            ['ROK SMK - PANJANG - UK. XXL', 7, 0],
            ['ROK SMK - PANJANG - UK. 3XL', 2, 0],
            ['ROK SMK - PANJANG - UK. 4XL', 3, 0],
            ['ROK SMK - PANJANG - UK. 5XL', 0, 0],
            ['ROK SMK - PENDEK - UK. XS', 0, 0],
            ['ROK SMK - PENDEK - UK. S', 0, 0],
            ['ROK SMK - PENDEK - UK. M', 0, 0],
            ['ROK SMK - PENDEK - UK. L', 0, 0],
            ['ROK SMK - PENDEK - UK. XL', 0, 0],
            ['ROK SMK - PENDEK - UK. XXL', 0, 0],
            ['ROK SMK - PENDEK - UK. 3XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 4XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 5XL', 0, 0],
            ['SEPATU - UK. 37', 18, 18],
            ['SEPATU - UK. 38', 16, 16],
            ['SEPATU - UK. 39', 31, 31],
            ['SEPATU - UK. 40', 31, 31],
            ['SEPATU - UK. 41', 22, 22],
            ['SEPATU - UK. 42', 18, 18],
            ['SEPATU - UK. 43', 13, 13],
            ['SEPATU - UK. 44', 10, 10],
            ['SEPATU - UK. 45', 4, 4],
            ['TAS SEKOLAH', 163, 163],
            ['DASI SMK', 163, 0],
            ['TOPI SMK', 74, 0],
            ['JILBAB SMK', 89, 0],
            ['SABUK SMK', 163, 163],
            ['KAOS KAKI SMK', 163, 163],
        ]],
        // SMKS ISTIQOMAH MUHAMMADIYAH 4 SAMARINDA - PO 1752, terkirim 876, kurang 876
        ['SMKS ISTIQOMAH MUHAMMADIYAH 4 SAMARINDA', 147, 'SMKS Istiqomah Muhammadiyah 4 Samarinda', [
            ['BAJU SMK - PENDEK - UK. XS', 0, 0],
            ['BAJU SMK - PENDEK - UK. S', 1, 0],
            ['BAJU SMK - PENDEK - UK. M', 21, 0],
            ['BAJU SMK - PENDEK - UK. L', 30, 0],
            ['BAJU SMK - PENDEK - UK. XL', 18, 0],
            ['BAJU SMK - PENDEK - UK. XXL', 10, 0],
            ['BAJU SMK - PENDEK - UK. 3XL', 1, 0],
            ['BAJU SMK - PENDEK - UK. 4XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 5XL', 3, 0],
            ['BAJU SMK - PANJANG - UK. XS', 0, 0],
            ['BAJU SMK - PANJANG - UK. S', 4, 0],
            ['BAJU SMK - PANJANG - UK. M', 20, 0],
            ['BAJU SMK - PANJANG - UK. L', 52, 0],
            ['BAJU SMK - PANJANG - UK. XL', 44, 0],
            ['BAJU SMK - PANJANG - UK. XXL', 7, 0],
            ['BAJU SMK - PANJANG - UK. 3XL', 3, 0],
            ['BAJU SMK - PANJANG - UK. 4XL', 1, 0],
            ['BAJU SMK - PANJANG - UK. 5XL', 4, 0],
            ['CELANA SMK - PANJANG - UK. XS', 0, 0],
            ['CELANA SMK - PANJANG - UK. S', 2, 0],
            ['CELANA SMK - PANJANG - UK. M', 31, 0],
            ['CELANA SMK - PANJANG - UK. L', 72, 0],
            ['CELANA SMK - PANJANG - UK. XL', 58, 0],
            ['CELANA SMK - PANJANG - UK. XXL', 18, 0],
            ['CELANA SMK - PANJANG - UK. 3XL', 5, 0],
            ['CELANA SMK - PANJANG - UK. 4XL', 0, 0],
            ['CELANA SMK - PANJANG - UK. 5XL', 8, 0],
            ['ROK SMK - PANJANG - UK. XS', 0, 0],
            ['ROK SMK - PANJANG - UK. S', 1, 0],
            ['ROK SMK - PANJANG - UK. M', 10, 0],
            ['ROK SMK - PANJANG - UK. L', 5, 0],
            ['ROK SMK - PANJANG - UK. XL', 8, 0],
            ['ROK SMK - PANJANG - UK. XXL', 1, 0],
            ['ROK SMK - PANJANG - UK. 3XL', 0, 0],
            ['ROK SMK - PANJANG - UK. 4XL', 0, 0],
            ['ROK SMK - PANJANG - UK. 5XL', 0, 0],
            ['ROK SMK - PENDEK - UK. XS', 0, 0],
            ['ROK SMK - PENDEK - UK. S', 0, 0],
            ['ROK SMK - PENDEK - UK. M', 0, 0],
            ['ROK SMK - PENDEK - UK. L', 0, 0],
            ['ROK SMK - PENDEK - UK. XL', 0, 0],
            ['ROK SMK - PENDEK - UK. XXL', 0, 0],
            ['ROK SMK - PENDEK - UK. 3XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 4XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 5XL', 0, 0],
            ['SEPATU - UK. 37', 4, 4],
            ['SEPATU - UK. 38', 9, 9],
            ['SEPATU - UK. 39', 15, 15],
            ['SEPATU - UK. 40', 37, 37],
            ['SEPATU - UK. 41', 39, 39],
            ['SEPATU - UK. 42', 64, 64],
            ['SEPATU - UK. 43', 24, 24],
            ['SEPATU - UK. 44', 16, 16],
            ['SEPATU - UK. 45', 11, 11],
            ['TAS SEKOLAH', 219, 219],
            ['DASI SMK', 219, 0],
            ['TOPI SMK', 195, 0],
            ['JILBAB SMK', 24, 0],
            ['SABUK SMK', 219, 219],
            ['KAOS KAKI SMK', 219, 219],
        ]],
        // SMKN 7 SAMARINDA - PO 2304, terkirim 1152, kurang 1152
        ['SMKN 7 SAMARINDA', 67, 'SMK NEGERI 7 SAMARINDA', [
            ['BAJU SMK - PENDEK - UK. XS', 0, 0],
            ['BAJU SMK - PENDEK - UK. S', 0, 0],
            ['BAJU SMK - PENDEK - UK. M', 2, 0],
            ['BAJU SMK - PENDEK - UK. L', 8, 0],
            ['BAJU SMK - PENDEK - UK. XL', 12, 0],
            ['BAJU SMK - PENDEK - UK. XXL', 10, 0],
            ['BAJU SMK - PENDEK - UK. 3XL', 3, 0],
            ['BAJU SMK - PENDEK - UK. 4XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 5XL', 2, 0],
            ['BAJU SMK - PANJANG - UK. XS', 0, 0],
            ['BAJU SMK - PANJANG - UK. S', 1, 0],
            ['BAJU SMK - PANJANG - UK. M', 18, 0],
            ['BAJU SMK - PANJANG - UK. L', 97, 0],
            ['BAJU SMK - PANJANG - UK. XL', 82, 0],
            ['BAJU SMK - PANJANG - UK. XXL', 30, 0],
            ['BAJU SMK - PANJANG - UK. 3XL', 8, 0],
            ['BAJU SMK - PANJANG - UK. 4XL', 9, 0],
            ['BAJU SMK - PANJANG - UK. 5XL', 6, 0],
            ['CELANA SMK - PANJANG - UK. XS', 0, 0],
            ['CELANA SMK - PANJANG - UK. S', 0, 0],
            ['CELANA SMK - PANJANG - UK. M', 5, 0],
            ['CELANA SMK - PANJANG - UK. L', 61, 0],
            ['CELANA SMK - PANJANG - UK. XL', 62, 0],
            ['CELANA SMK - PANJANG - UK. XXL', 33, 0],
            ['CELANA SMK - PANJANG - UK. 3XL', 11, 0],
            ['CELANA SMK - PANJANG - UK. 4XL', 8, 0],
            ['CELANA SMK - PANJANG - UK. 5XL', 7, 0],
            ['ROK SMK - PANJANG - UK. XS', 0, 0],
            ['ROK SMK - PANJANG - UK. S', 1, 0],
            ['ROK SMK - PANJANG - UK. M', 14, 0],
            ['ROK SMK - PANJANG - UK. L', 45, 0],
            ['ROK SMK - PANJANG - UK. XL', 28, 0],
            ['ROK SMK - PANJANG - UK. XXL', 9, 0],
            ['ROK SMK - PANJANG - UK. 3XL', 2, 0],
            ['ROK SMK - PANJANG - UK. 4XL', 0, 0],
            ['ROK SMK - PANJANG - UK. 5XL', 2, 0],
            ['ROK SMK - PENDEK - UK. XS', 0, 0],
            ['ROK SMK - PENDEK - UK. S', 0, 0],
            ['ROK SMK - PENDEK - UK. M', 0, 0],
            ['ROK SMK - PENDEK - UK. L', 0, 0],
            ['ROK SMK - PENDEK - UK. XL', 0, 0],
            ['ROK SMK - PENDEK - UK. XXL', 0, 0],
            ['ROK SMK - PENDEK - UK. 3XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 4XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 5XL', 0, 0],
            ['SEPATU - UK. 37', 8, 8],
            ['SEPATU - UK. 38', 25, 25],
            ['SEPATU - UK. 39', 29, 29],
            ['SEPATU - UK. 40', 50, 50],
            ['SEPATU - UK. 41', 49, 49],
            ['SEPATU - UK. 42', 51, 51],
            ['SEPATU - UK. 43', 41, 41],
            ['SEPATU - UK. 44', 32, 32],
            ['SEPATU - UK. 45', 3, 3],
            ['TAS SEKOLAH', 288, 288],
            ['DASI SMK', 288, 0],
            ['TOPI SMK', 199, 0],
            ['JILBAB SMK', 89, 0],
            ['SABUK SMK', 288, 288],
            ['KAOS KAKI SMK', 288, 288],
        ]],
        // SMKN 8 SAMARINDA - PO 3000, terkirim 2438, kurang 562
        ['SMKN 8 SAMARINDA', 69, 'SMK Negeri 8 Samarinda', [
            ['BAJU SMK - PENDEK - UK. XS', 0, 0],
            ['BAJU SMK - PENDEK - UK. S', 0, 0],
            ['BAJU SMK - PENDEK - UK. M', 0, 0],
            ['BAJU SMK - PENDEK - UK. L', 0, 0],
            ['BAJU SMK - PENDEK - UK. XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. XXL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 3XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 4XL', 0, 0],
            ['BAJU SMK - PENDEK - UK. 5XL', 0, 0],
            ['BAJU SMK - PANJANG - UK. XS', 1, 1],
            ['BAJU SMK - PANJANG - UK. S', 20, 0],
            ['BAJU SMK - PANJANG - UK. M', 95, 40],
            ['BAJU SMK - PANJANG - UK. L', 145, 145],
            ['BAJU SMK - PANJANG - UK. XL', 86, 18],
            ['BAJU SMK - PANJANG - UK. XXL', 19, 19],
            ['BAJU SMK - PANJANG - UK. 3XL', 5, 5],
            ['BAJU SMK - PANJANG - UK. 4XL', 1, 1],
            ['BAJU SMK - PANJANG - UK. 5XL', 3, 3],
            ['CELANA SMK - PANJANG - UK. XS', 2, 2],
            ['CELANA SMK - PANJANG - UK. S', 4, 4],
            ['CELANA SMK - PANJANG - UK. M', 21, 21],
            ['CELANA SMK - PANJANG - UK. L', 61, 18],
            ['CELANA SMK - PANJANG - UK. XL', 45, 4],
            ['CELANA SMK - PANJANG - UK. XXL', 12, 12],
            ['CELANA SMK - PANJANG - UK. 3XL', 6, 6],
            ['CELANA SMK - PANJANG - UK. 4XL', 1, 1],
            ['CELANA SMK - PANJANG - UK. 5XL', 2, 2],
            ['ROK SMK - PANJANG - UK. XS', 1, 1],
            ['ROK SMK - PANJANG - UK. S', 13, 13],
            ['ROK SMK - PANJANG - UK. M', 53, 0],
            ['ROK SMK - PANJANG - UK. L', 83, 27],
            ['ROK SMK - PANJANG - UK. XL', 49, 49],
            ['ROK SMK - PANJANG - UK. XXL', 20, 0],
            ['ROK SMK - PANJANG - UK. 3XL', 1, 1],
            ['ROK SMK - PANJANG - UK. 4XL', 0, 0],
            ['ROK SMK - PANJANG - UK. 5XL', 1, 1],
            ['ROK SMK - PENDEK - UK. XS', 0, 0],
            ['ROK SMK - PENDEK - UK. S', 0, 0],
            ['ROK SMK - PENDEK - UK. M', 0, 0],
            ['ROK SMK - PENDEK - UK. L', 0, 0],
            ['ROK SMK - PENDEK - UK. XL', 0, 0],
            ['ROK SMK - PENDEK - UK. XXL', 0, 0],
            ['ROK SMK - PENDEK - UK. 3XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 4XL', 0, 0],
            ['ROK SMK - PENDEK - UK. 5XL', 0, 0],
            ['SEPATU - UK. 37', 36, 36],
            ['SEPATU - UK. 38', 45, 45],
            ['SEPATU - UK. 39', 87, 87],
            ['SEPATU - UK. 40', 69, 69],
            ['SEPATU - UK. 41', 76, 76],
            ['SEPATU - UK. 42', 33, 33],
            ['SEPATU - UK. 43', 20, 20],
            ['SEPATU - UK. 44', 6, 6],
            ['SEPATU - UK. 45', 3, 3],
            ['TAS SEKOLAH', 375, 375],
            ['DASI SMK', 375, 375],
            ['TOPI SMK', 169, 169],
            ['JILBAB SMK', 206, 0],
            ['SABUK SMK', 375, 375],
            ['KAOS KAKI SMK', 375, 375],
        ]],
    ];

    private bool $dryRun = false;

    private ?int $userId = null;

    /** @var array<int,string> */
    private array $masalah = [];

    public function run(): void
    {
        $this->dryRun = filter_var(env('SEEDER_DRY_RUN', false), FILTER_VALIDATE_BOOLEAN);
        $this->userId = User::where('email', 'superadmin@superadmin.com')->value('id') ?? User::min('id');

        $data = $this->bacaData();
        $barangIds = Barang::pluck('id', 'nama_barang');

        $totalBarisTurun = 0;
        $totalBarisHapus = 0;
        $totalQtyDikembalikan = 0;

        try {
            DB::beginTransaction();

            foreach ($data['sekolah'] as $sekolah) {
                $ringkas = $this->perbaikiSekolah($sekolah, $barangIds);

                $totalBarisTurun += $ringkas['baris_turun'];
                $totalBarisHapus += $ringkas['baris_hapus'];
                $totalQtyDikembalikan += $ringkas['qty_kembali'];
            }

            if ($this->dryRun) {
                DB::rollBack();
                $this->command->warn('DRY RUN: semua perubahan dibatalkan.');
            } else {
                DB::commit();
                ReportStokPosView::generate();
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->command->error('Gagal: ' . $e->getMessage() . ' (baris ' . $e->getLine() . ')');

            return;
        }

        $this->command->info(str_repeat('=', 70));
        $this->command->info('Baris pengeluaran diturunkan qty : ' . $totalBarisTurun);
        $this->command->info('Baris pengeluaran dihapus        : ' . $totalBarisHapus);
        $this->command->info('Qty dikembalikan ke stok         : ' . $totalQtyDikembalikan);

        foreach ($this->masalah as $masalah) {
            $this->command->warn('PERIKSA: ' . $masalah);
        }
    }

    /**
     * @param  array<string,mixed>  $sekolah
     * @param  \Illuminate\Support\Collection<string,int>  $barangIds
     * @return array{baris_turun:int,baris_hapus:int,qty_kembali:int}
     */
    private function perbaikiSekolah(array $sekolah, $barangIds): array
    {
        $kosong = ['baris_turun' => 0, 'baris_hapus' => 0, 'qty_kembali' => 0];

        $customerId = (int) $sekolah['customer_id'];
        $label = $sekolah['label_excel'];

        $customer = Customer::find($customerId);
        if (! $customer) {
            $this->masalah[] = $label . ': customer_id ' . $customerId . ' tidak ditemukan, dilewati.';

            return $kosong;
        }

        // Satu customer idealnya punya satu surat jalan; kalau lebih, pakai yang terbaru.
        $suratJalan = SuratJalanCustomer::where('customer_id', $customerId)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->first();

        if (! $suratJalan) {
            $this->masalah[] = $label . ': belum punya surat jalan, dilewati.';

            return $kosong;
        }

        $pengeluaranIds = DB::table('surat_jalan_customer_pengeluaran')
            ->where('surat_jalan_customer_id', $suratJalan->id)
            ->pluck('pengeluaran_id')
            ->all();

        if (empty($pengeluaranIds)) {
            $this->masalah[] = $label . ': surat jalan ' . $suratJalan->nomor_surat_jalan . ' belum terhubung ke pengeluaran, dilewati.';

            return $kosong;
        }

        $baris = PengeluaranBarang::whereIn('pengeluaran_id', $pengeluaranIds)
            ->whereHas('pengeluaran')
            ->with(['pengeluaran', 'barang:id,satuan'])
            ->orderBy('pengeluaran_id')
            ->orderBy('id')
            ->get()
            ->groupBy('barang_id');

        $barisTurun = 0;
        $barisHapus = 0;
        $qtyKembali = 0;

        $this->command->info(str_repeat('-', 70));
        $this->command->info($label . ' (customer_id ' . $customerId . ') - SJ ' . $suratJalan->nomor_surat_jalan);

        foreach ($sekolah['items'] as $item) {
            $namaBarang = $item['barang'];
            $target = (int) $item['terkirim'];

            $barangId = $barangIds[$namaBarang] ?? null;
            if (! $barangId) {
                $this->masalah[] = $label . ': barang "' . $namaBarang . '" tidak ada di master barang.';

                continue;
            }

            /** @var \Illuminate\Support\Collection<int,PengeluaranBarang> $rows */
            $rows = $baris->get($barangId, collect());
            $sekarang = (int) $rows->sum('qty');
            $baris->forget($barangId);

            if ($sekarang === $target) {
                continue;
            }

            if ($sekarang < $target) {
                // Butuh pengeluaran baru; tidak dibuat otomatis supaya tidak mengarang pengiriman.
                $this->masalah[] = sprintf(
                    '%s: %s terkirim di sistem %d, di revisi %d (kurang %d) - perlu pengeluaran baru manual.',
                    $label,
                    $namaBarang,
                    $sekarang,
                    $target,
                    $target - $sekarang
                );

                continue;
            }

            // Kelebihan: turunkan mulai dari baris terakhir supaya pengeluaran awal tetap utuh.
            $sisaKelebihan = $sekarang - $target;
            $qtyKembali += $sisaKelebihan;

            foreach ($rows->reverse() as $row) {
                if ($sisaKelebihan <= 0) {
                    break;
                }

                $qtyLama = (int) $row->qty;
                $potong = min($qtyLama, $sisaKelebihan);
                $qtyBaru = $qtyLama - $potong;
                $sisaKelebihan -= $potong;

                $this->kembalikanStok($row, $potong);

                if ($qtyBaru === 0) {
                    $row->qty = 0;
                    $row->last_updated_by = $this->userId;
                    $row->deleted_by = $this->userId;
                    $row->save();
                    $row->delete();
                    $barisHapus++;
                } else {
                    $row->qty = $qtyBaru;
                    $row->last_updated_by = $this->userId;
                    $row->save();
                    $barisTurun++;
                }

                $this->command->line(sprintf('  %-32s %5d -> %-5d (kembali %d)', $namaBarang, $qtyLama, $qtyBaru, $potong));
            }
        }

        foreach ($baris as $barangId => $rows) {
            $nama = Barang::where('id', $barangId)->value('nama_barang') ?? ('barang_id ' . $barangId);
            $this->masalah[] = sprintf(
                '%s: %s terkirim %d di sistem tapi tidak ada di file revisi.',
                $label,
                $nama,
                (int) $rows->sum('qty')
            );
        }

        return ['baris_turun' => $barisTurun, 'baris_hapus' => $barisHapus, 'qty_kembali' => $qtyKembali];
    }

    /**
     * Pengeluaran yang sudah diverifikasi sudah memotong kartu stok, jadi qty yang
     * dibatalkan harus dikembalikan lewat kartu stok juga.
     */
    private function kembalikanStok(PengeluaranBarang $row, int $qty): void
    {
        if ($qty <= 0) {
            return;
        }

        /** @var Pengeluaran|null $pengeluaran */
        $pengeluaran = $row->pengeluaran;
        if (! $pengeluaran || ! $pengeluaran->is_verified) {
            return;
        }

        StokBarang::create([
            'barang_id' => $row->barang_id,
            'barang_varian_id' => $row->barang_varian_id,
            'gudang_id' => $pengeluaran->gudang_id,
            'qty' => $qty,
            'satuan' => $row->satuan ?? optional($row->barang)->satuan,
            'keterangan' => 'KOREKSI OUT ' . ($pengeluaran->nomor ?? $pengeluaran->id) . ' - revisi terkirim 9 sekolah',
            'ref_model' => PengeluaranBarang::class,
            'ref_id' => $row->id,
            'created_by' => $this->userId,
            'last_updated_by' => $this->userId,
        ]);
    }

    /**
     * Ubah DATA_SEKOLAH yang ringkas menjadi bentuk yang dipakai perbaikiSekolah().
     *
     * @return array{sekolah:array<int,array<string,mixed>>}
     */
    private function bacaData(): array
    {
        $sekolah = [];

        foreach (self::DATA_SEKOLAH as [$label, $customerId, $namaCustomer, $items]) {
            $daftarBarang = [];
            foreach ($items as [$namaBarang, $po, $terkirim]) {
                $daftarBarang[] = [
                    'barang' => $namaBarang,
                    'po' => $po,
                    'terkirim' => $terkirim,
                ];
            }

            $sekolah[] = [
                'label_excel' => $label,
                'customer_id' => $customerId,
                'nama_customer' => $namaCustomer,
                'items' => $daftarBarang,
            ];
        }

        return ['sekolah' => $sekolah];
    }
}
