<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\KategoriBarang;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ImportNewBarangSeeder extends Seeder
{

    // php artisan db:seed --class=ImportNewBarangSeeder
    /**
     * Run the database seeds.
     */
    public function run(): void
    {


        $datas = $this->datas();


        foreach ($datas as $key => $d) {

   

            $kategori_barang = KategoriBarang::firstOrCreate([
                'nama_kategori_barang'=>'ALL'
            ]);


            Barang::firstOrCreate(['kode_barang'=>$d->kode_barang,])->update([
                'barcode_barang'=>$d->kode_barang,
                'kode_barang'=>$d->kode_barang,
                 'nama_barang'=>$d->nama_barang,
                'deskripsi'=>$d->deskripsi ?? "",
                'satuan'=>$d->satuan,
                'kategori_barang_id'=>$kategori_barang->id
            ]);
            // print_r($d);exit;
        }
    }


    public function datas()
    {
        return $datas = json_decode('[
  {"barcode": "M1-SPT001", "kode_barang": "M1-SPT001", "nama_barang": "SEPATU MODEL 1 - UK 29", "satuan": "PCS"},
  {"barcode": "M1-SPT002", "kode_barang": "M1-SPT002", "nama_barang": "SEPATU MODEL 1 - UK 30", "satuan": "PCS"},
  {"barcode": "M1-SPT003", "kode_barang": "M1-SPT003", "nama_barang": "SEPATU MODEL 1 - UK 31", "satuan": "PCS"},
  {"barcode": "M1-SPT004", "kode_barang": "M1-SPT004", "nama_barang": "SEPATU MODEL 1 - UK 32", "satuan": "PCS"},
  {"barcode": "M1-SPT005", "kode_barang": "M1-SPT005", "nama_barang": "SEPATU MODEL 1 - UK 33", "satuan": "PCS"},
  {"barcode": "M1-SPT006", "kode_barang": "M1-SPT006", "nama_barang": "SEPATU MODEL 1 - UK 34", "satuan": "PCS"},
  {"barcode": "M1-SPT007", "kode_barang": "M1-SPT007", "nama_barang": "SEPATU MODEL 1 - UK 35", "satuan": "PCS"},
  {"barcode": "M1-SPT008", "kode_barang": "M1-SPT008", "nama_barang": "SEPATU MODEL 1 - UK 36", "satuan": "PCS"},
  {"barcode": "M1-SPT009", "kode_barang": "M1-SPT009", "nama_barang": "SEPATU MODEL 1 - UK 37", "satuan": "PCS"},
  {"barcode": "M1-SPT010", "kode_barang": "M1-SPT010", "nama_barang": "SEPATU MODEL 1 - UK 38", "satuan": "PCS"},
  {"barcode": "M1-SPT011", "kode_barang": "M1-SPT011", "nama_barang": "SEPATU MODEL 1 - UK 39", "satuan": "PCS"},
  {"barcode": "M1-SPT012", "kode_barang": "M1-SPT012", "nama_barang": "SEPATU MODEL 1 - UK 40", "satuan": "PCS"},
  {"barcode": "M1-SPT013", "kode_barang": "M1-SPT013", "nama_barang": "SEPATU MODEL 1 - UK 41", "satuan": "PCS"},
  {"barcode": "M1-SPT014", "kode_barang": "M1-SPT014", "nama_barang": "SEPATU MODEL 1 - UK 42", "satuan": "PCS"},
  {"barcode": "M1-SPT015", "kode_barang": "M1-SPT015", "nama_barang": "SEPATU MODEL 1 - UK 43", "satuan": "PCS"},
  {"barcode": "M1-SPT016", "kode_barang": "M1-SPT016", "nama_barang": "SEPATU MODEL 1 - UK 44", "satuan": "PCS"},
  {"barcode": "M1-SPT017", "kode_barang": "M1-SPT017", "nama_barang": "SEPATU MODEL 1 - UK 45", "satuan": "PCS"},
  {"barcode": "M2-SPT018", "kode_barang": "M2-SPT018", "nama_barang": "SEPATU MODEL 2 - UK 33", "satuan": "PCS"},
  {"barcode": "M2-SPT019", "kode_barang": "M2-SPT019", "nama_barang": "SEPATU MODEL 2 - UK 34", "satuan": "PCS"},
  {"barcode": "M2-SPT020", "kode_barang": "M2-SPT020", "nama_barang": "SEPATU MODEL 2 - UK 35", "satuan": "PCS"},
  {"barcode": "M2-SPT021", "kode_barang": "M2-SPT021", "nama_barang": "SEPATU MODEL 2 - UK 36", "satuan": "PCS"},
  {"barcode": "M2-SPT022", "kode_barang": "M2-SPT022", "nama_barang": "SEPATU MODEL 2 - UK 37", "satuan": "PCS"},
  {"barcode": "M2-SPT023", "kode_barang": "M2-SPT023", "nama_barang": "SEPATU MODEL 2 - UK 38", "satuan": "PCS"},
  {"barcode": "M2-SPT024", "kode_barang": "M2-SPT024", "nama_barang": "SEPATU MODEL 2 - UK 39", "satuan": "PCS"},
  {"barcode": "M2-SPT025", "kode_barang": "M2-SPT025", "nama_barang": "SEPATU MODEL 2 - UK 40", "satuan": "PCS"},
  {"barcode": "M2-SPT026", "kode_barang": "M2-SPT026", "nama_barang": "SEPATU MODEL 2 - UK 41", "satuan": "PCS"},
  {"barcode": "M2-SPT027", "kode_barang": "M2-SPT027", "nama_barang": "SEPATU MODEL 2 - UK 42", "satuan": "PCS"},
  {"barcode": "M2-SPT028", "kode_barang": "M2-SPT028", "nama_barang": "SEPATU MODEL 2 - UK 43", "satuan": "PCS"},
  {"barcode": "M2-SPT029", "kode_barang": "M2-SPT029", "nama_barang": "SEPATU MODEL 2 - UK 44", "satuan": "PCS"},
  {"barcode": "M2-SPT030", "kode_barang": "M2-SPT030", "nama_barang": "SEPATU MODEL 2 - UK 45", "satuan": "PCS"},
  {"barcode": "M2-SPT031", "kode_barang": "M2-SPT031", "nama_barang": "SEPATU MODEL 2 - UK 46", "satuan": "PCS"},
  {"barcode": "M2-SPT032", "kode_barang": "M2-SPT032", "nama_barang": "SEPATU MODEL 2 - UK 47", "satuan": "PCS"},
  {"barcode": "M2-SPT033", "kode_barang": "M2-SPT033", "nama_barang": "SEPATU MODEL 2 - UK 48", "satuan": "PCS"},
  {"barcode": "TAS-001", "kode_barang": "TAS-001", "nama_barang": "TAS SEKOLAH", "satuan": "PCS"}
]
');
    }
}
