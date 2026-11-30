<?php

namespace App\Support;

class VendorColumns
{
    /**
     * Kolom yang dipakai untuk template/import vendor.
     */
    public static function importHeadings(): array
    {
        return [
            'kode_vendor',
            'nama_vendor',
            'no_wa',
            'alamat',
        ];
    }
}

