<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Barang;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderBarang;
use App\Models\EkstraOrder;
use App\Models\Kota;
use Carbon\Carbon;
use DB;


class ImportDataSmdSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */

    // php artisan db:seed --class=ImportDataSmdSeeder
    public function run(): void
    {
        // Daftar file JSON yang akan dibaca

        $iterasixx= 0;
        $files = [
            'hasil_akhir_hasil_final.xlsx.json',
        ];

        $dataPath = database_path('seeders/data/');

        foreach ($files as $file) {
            $filePath = $dataPath . $file;
            
            // Cek apakah file ada
            if (!file_exists($filePath)) {
                $this->command->warn("File tidak ditemukan: {$file}");
                continue;
            }

            $this->command->info("Memproses file: {$file}");

            // Baca file JSON
            $jsonContent = file_get_contents($filePath);
            $datas = json_decode($jsonContent);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->command->error("Error membaca JSON dari {$file}: " . json_last_error_msg());
                continue;
            }

            // Proses setiap data
            foreach ($datas as $key => $d) {
                if ($d->sekolah != "") {
                    

                    


                    $clean_city = trim(preg_replace('/\s+/', ' ', preg_replace('/\b(kota|kabupaten)\b/i', '', preg_replace('/[^\p{L}\s]/u', '', $d->kabupaten))));
                    $kota = Kota::where('nama_kota',"LIKE","%".$clean_city."%")->first();


                    $customer = Customer::create([
                        'nama_customer'=>$d->sekolah,
                        'kota_id'=>$kota->id,
                        'jenis_sekolah'=>$d->jenis_sekolah
                    ]);


                    if(!isset($kota->id)){
                        print("000000000000000000000");
                        print_r("KOTA TIDAK DITEMUKAN |".$clean_city);
                        exit;
                    }
                    // /

                    
                    if(count($d->barang) < 1){
                        print_r( "JUMLAH BARANG". count($d->barang));
                        continue;
                    }



                    
                    $co = CustomerOrder::create([
                        'nomor' => "SO-".($iterasixx++),
                        'tanggal' => Carbon::now()->format('Y-m-d'),
                        'tanggal_deadline' => "2025-12-12",
                        'customer_id' => $customer->id,
                        'catatan' => "",
                        "is_verified"=>1,
                    ]);

                    foreach ($d->barang as $keys => $barang) {
                        try {
                            $old_barang = Barang::where('nama_barang', $barang->nama)->firstOrFail();
                            
                            if ($barang->qty > 0) {
                                print_r([
                                    "id" => $old_barang->id,
                                    "nama_barang" => $old_barang->nama_barang,
                                    "qty" => $barang->qty
                                ]);
                                print("\n");
                            }

                            if (!isset($old_barang->id)) {
                                print_r(json_decode(json_encode($old_barang)));
                                exit;
                            }


                            CustomerOrderBarang::create([
                                'customer_order_id'=>$co->id,
                                'barang_id'=>$old_barang->id,
                                'qty'=>$barang->qty,
                                'satuan'=>$old_barang->satuan
                            ]);


                        } catch (\Exception $e) {
                            $this->command->error("Error untuk barang '{$barang->nama}': " . $e->getMessage());
                        }
                    }

                    $totalQty = $co->barangs()->whereNull('parent_id')->whereNull('deleted_at')->sum('qty');
                    $co->update(['jumlah_qty' => $totalQty]);

                }
            }
        }


        // Ambil data sum qty per barang_id
            $sumQty = CustomerOrderBarang::join('customer_orders', 'customer_orders.id', 'customer_order_barangs.customer_order_id')
                ->whereNull('customer_order_barangs.parent_id')
                ->where('customer_orders.is_verified', 1)
                ->select(
                    'customer_order_barangs.barang_id',
                    DB::raw('coalesce(SUM(customer_order_barangs.qty)) as qty')
                )
                ->groupBy('customer_order_barangs.barang_id')
                ->get();

            // Update ke tabel ekstra_orders
            foreach ($sumQty as $item) {
                EkstraOrder::updateOrCreate(
                    ['barang_id' => $item->barang_id],
                    [
                        'qty_order' => $item->qty
                    ]
                );
            }



        $this->command->info("Seeding selesai!");
    }
}