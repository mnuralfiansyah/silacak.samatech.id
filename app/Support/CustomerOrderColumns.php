<?php

namespace App\Support;

class CustomerOrderColumns
{
    /**
     * Kolom template import Customer Order.
     * Baris merepresentasikan 1 item; gunakan nilai yang sama pada kolom nomor untuk mengelompokkan ke satu order.
     */
    public static function importHeadings(): array
    {
        return [
            'nomor',
            'tanggal',
            'tanggal_deadline',
            'customer_id',
            'catatan',
            'barang_id',
            'barang_varian_id',
            'qty',
            'satuan',
            'harga',
        ];
    }
}

