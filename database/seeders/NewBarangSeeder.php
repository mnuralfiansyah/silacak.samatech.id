<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\KategoriBarang;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class NewBarangSeeder extends Seeder
{

    // php artisan db:seed --class=NewBarangSeeder
    /**
     * Run the database seeds.
     */
    public function run(): void
    {


        $datas = $this->datas();


        foreach ($datas as $key => $d) {



            $kategori_barang = KategoriBarang::firstOrCreate([
                'nama_kategori_barang' => 'ALL'
            ]);


            Barang::firstOrCreate(['kode_barang' => $d->kode_barang,])->update([
                'barcode_barang' => $d->kode_barang,
                'kode_barang' => $d->kode_barang,
                'nama_barang' => $d->nama_barang,
                'deskripsi' => $d->deskripsi ?? "",
                'satuan' => $d->satuan,
                'kategori_barang_id' => $kategori_barang->id
            ]);
            // print_r($d);exit;
        }
    }


    public function datas()
    {
        return $datas = json_decode('[
    {
        "barcode": "GA-0001",
        "kode_barang": "GA-0001",
        "nama_barang": "GAMIS PUTRA - UK. XS",
        "satuan": "PCS"
    },
    {
        "barcode": "GA-0002",
        "kode_barang": "GA-0002",
        "nama_barang": "GAMIS PUTRA - UK. S",
        "satuan": "PCS"
    },
    {
        "barcode": "GA-0003",
        "kode_barang": "GA-0003",
        "nama_barang": "GAMIS PUTRA - UK. M",
        "satuan": "PCS"
    },
    {
        "barcode": "GA-0004",
        "kode_barang": "GA-0004",
        "nama_barang": "GAMIS PUTRA - UK. L",
        "satuan": "PCS"
    },
    {
        "barcode": "GA-0005",
        "kode_barang": "GA-0005",
        "nama_barang": "GAMIS PUTRA - UK. XL",
        "satuan": "PCS"
    },
    {
        "barcode": "GA-0006",
        "kode_barang": "GA-0006",
        "nama_barang": "GAMIS PUTRA - UK. 2XL",
        "satuan": "PCS"
    },
    {
        "barcode": "GA-0007",
        "kode_barang": "GA-0007",
        "nama_barang": "GAMIS PUTRA - UK. 3XL",
        "satuan": "PCS"
    },
    {
        "barcode": "GA-0008",
        "kode_barang": "GA-0008",
        "nama_barang": "GAMIS PUTRA - UK. 4XL",
        "satuan": "PCS"
    },
    {
        "barcode": "GI-0001",
        "kode_barang": "GI-0001",
        "nama_barang": "GAMIS PUTRI - UK. XS",
        "satuan": "PCS"
    },
    {
        "barcode": "GI-0002",
        "kode_barang": "GI-0002",
        "nama_barang": "GAMIS PUTRI - UK. S",
        "satuan": "PCS"
    },
    {
        "barcode": "GI-0003",
        "kode_barang": "GI-0003",
        "nama_barang": "GAMIS PUTRI - UK. M",
        "satuan": "PCS"
    },
    {
        "barcode": "GI-0004",
        "kode_barang": "GI-0004",
        "nama_barang": "GAMIS PUTRI - UK. L",
        "satuan": "PCS"
    },
    {
        "barcode": "GI-0005",
        "kode_barang": "GI-0005",
        "nama_barang": "GAMIS PUTRI - UK. XL",
        "satuan": "PCS"
    },
    {
        "barcode": "GI-0006",
        "kode_barang": "GI-0006",
        "nama_barang": "GAMIS PUTRI - UK. 2XL",
        "satuan": "PCS"
    },
    {
        "barcode": "GI-0007",
        "kode_barang": "GI-0007",
        "nama_barang": "GAMIS PUTRI - UK. 3XL",
        "satuan": "PCS"
    },
    {
        "barcode": "GI-0008",
        "kode_barang": "GI-0008",
        "nama_barang": "GAMIS PUTRI - UK. 4XL",
        "satuan": "PCS"
    },
    {
        "barcode": "JB-0001",
        "kode_barang": "JB-0001",
        "nama_barang": "JILBAB",
        "satuan": "PCS"
    },
    {
        "barcode": "PC-0001",
        "kode_barang": "PC-0001",
        "nama_barang": "PECI - UK. 5",
        "satuan": "PCS"
    },
    {
        "barcode": "PC-0002",
        "kode_barang": "PC-0002",
        "nama_barang": "PECI - UK. 6",
        "satuan": "PCS"
    },
    {
        "barcode": "PC-0003",
        "kode_barang": "PC-0003",
        "nama_barang": "PECI - UK. 7",
        "satuan": "PCS"
    },
    {
        "barcode": "PC-0004",
        "kode_barang": "PC-0004",
        "nama_barang": "PECI - UK. 8",
        "satuan": "PCS"
    }
]
');
    }
}
