<?php

namespace App\Support;

class BarangColumns
{
    /**
     * Kolom yang dipakai pada template/import barang.
     * Catatan: penyedia_id tidak disertakan karena mengikuti user login.
     */
    public static function importHeadings(): array
    {
        return [
            'Barcode',
            'Nama Barang',
            'Satuan',
            'Deskripsi',
        ];
    }

    public static function importKeys(): array
    {
        return [
            'barcode',
            'nama_barang',
            'satuan',
            'deskripsi',
        ];
    }

    /**
     * Kolom dan heading untuk export daftar barang.
     */
    public static function exportColumns(): array
    {
        return [
            'barcode_barang',
            'kode_barang',
            'nama_barang',
            'kategori_barang_id',
            'satuan',
            'deskripsi',
            'created_at',
        ];
    }

    public static function exportHeadings(): array
    {
        return [
            'Barcode',
            'Kode Barang',
            'Nama Barang',
            'Kategori Barang ID',
            'Satuan',
            'Deskripsi',
            'Dibuat Pada',
        ];
    }
}
