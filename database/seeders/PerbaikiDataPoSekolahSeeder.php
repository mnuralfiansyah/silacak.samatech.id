<?php

namespace Database\Seeders;


use DB;
use App\Models\Barang;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderBarang;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PerbaikiDataPoSekolahSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    // php artisan db:seed --class=PerbaikiDataPoSekolahSeeder
    public function run(): void
    {
        

        try {
            DB::beginTransaction();


            $cbs =  CustomerOrderBarang::whereNull('satuan')->get();

            foreach ($cbs as $key => $cb) {
                $barang = Barang::findOrFail($cb->barang_id);

                CustomerOrderBarang::where('id',$cb->id)
                ->update([
                    'satuan'=>$barang->satuan
                ]);
            }
        //     $customer_orders = CustomerOrder::where('is_verified', 1)
        //     ->with(['barangs'])
        //     ->with(['customer'])
        //     ->get();


        // // CustomerOrderBarang
        // foreach ($customer_orders as $key => $cs) {
        //     $jumlah_pria =  CustomerOrderBarang::whereNull('parent_id')->where('customer_order_id', $cs->id)->whereIn('barang_id', function ($q) {
        //         $q->select('id')->from('barangs')->where('nama_barang', 'LIKE', 'CELANA%');
        //     })->sum('qty');

        //     $jumlah_wanita =  CustomerOrderBarang::whereNull('parent_id')->where('customer_order_id', $cs->id)->whereIn('barang_id', function ($q) {
        //         $q->select('id')->from('barangs')->where('nama_barang', 'LIKE', 'ROK%');
        //     })->sum('qty');

        //     $jumlah_siswa =  CustomerOrderBarang::whereNull('parent_id')->where('customer_order_id', $cs->id)->whereIn('barang_id', function ($q) {
        //         $q->select('id')->from('barangs')->where('nama_barang', 'LIKE', 'RANSEL%');
        //     })->sum('qty');


        //     $cs->update([
        //         'jumlah_pria' => $jumlah_pria,
        //         'jumlah_wanita' => $jumlah_wanita,
        //         'jumlah_siswa' => $jumlah_siswa,
        //     ]);


        //     $id_topi_barang = Barang::where('nama_barang', 'TOPI ' . $cs->customer->jenis_sekolah)->firstOrFail()->id;
        //     $id_dasi_barang = Barang::where('nama_barang', 'DASI ' . $cs->customer->jenis_sekolah)->firstOrFail()->id;
        //     $id_sabuk_barang = Barang::where('nama_barang', 'SABUK ' . $cs->customer->jenis_sekolah)->firstOrFail()->id;
        //     $id_kaoskaki_barang = Barang::where('nama_barang', 'KAOS KAKI ' . $cs->customer->jenis_sekolah)->firstOrFail()->id;
        //     $id_jilbab_barang  =  Barang::where('nama_barang', 'JILBAB ' . $cs->customer->jenis_sekolah)->firstOrFail()->id;
        //     // $penentuan_sabuk = 


        //    $qty_jilbab =   CustomerOrderBarang::where('customer_order_id', $cs->id)->where('barang_id', $id_jilbab_barang)->first()->qty ?? 0;

        //     $qty_topi_barang = $jumlah_siswa - $qty_jilbab ;

        //     $qty_sabuk_barang = $jumlah_siswa;
        //     // $qty_sabuk_barang = $jumlah_siswa;
        //     $qty_dasi_barang = $jumlah_siswa;
        //     $qty_kaoskaki_barang = $jumlah_siswa;

           

           

        //     // sabuk
        //     CustomerOrderBarang::create([
        //         'customer_order_id' => $cs->id,
        //         'barang_id' => $id_sabuk_barang,
        //         'qty' => $qty_sabuk_barang
        //     ]);

        //     // topi
        //     CustomerOrderBarang::create([
        //         'customer_order_id' => $cs->id,
        //         'barang_id' => $id_topi_barang,
        //         'qty' => $qty_topi_barang
        //     ]);


        //     // kaos kaki
        //     CustomerOrderBarang::create([
        //         'customer_order_id' => $cs->id,
        //         'barang_id' => $id_kaoskaki_barang,
        //         'qty' => $qty_kaoskaki_barang
        //     ]);


        //     // dasi
        //     CustomerOrderBarang::create([
        //         'customer_order_id' => $cs->id,
        //         'barang_id' => $id_dasi_barang,
        //         'qty' => $qty_dasi_barang
        //     ]);
        // }

        DB::commit();
        } catch (\Throwable $th) {
            //throw $th;

            DB::rollback();
            print_r([$th->getMessage(),$th->getLine()]);
        }

        
    }
}
