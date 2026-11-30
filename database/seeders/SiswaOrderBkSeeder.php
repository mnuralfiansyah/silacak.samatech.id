<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderBarang;
use App\Models\CustomerOrderSiswa;
use App\Models\CustomerOrderSiswaItem;
use App\Models\Siswa;
use DB;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SiswaOrderBkSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */

    // php artisan db:seed --class=SiswaOrderSeeder
    public function run(): void
    {
        try {
            DB::beginTransaction();
            $jsonPath = database_path('seeders/data/data_siswa_order.json');

            if (!file_exists($jsonPath)) {
                throw new \Exception("File tidak ditemukan: {$jsonPath}");
            }

            $data = (object) json_decode(file_get_contents($jsonPath));

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('JSON tidak valid: ' . json_last_error_msg());
            }

            // print_r($data);

            foreach ($data as $key => $sekolah) {
                $customer =  Customer::where('nama_customer', $sekolah->nama_sekolah)->firstOrCreate([
                    'nama_customer' => 'SMK AJI BAIDURI LOA JANAN'
                ]);


                // Hitung total siswa per gender dari data child
                $jumlah_pria  = collect($sekolah->child)->where('jenis_kelamin', 'L')->count();
                $jumlah_wanita = collect($sekolah->child)->where('jenis_kelamin', 'P')->count();
                $jumlah_siswa  = count($sekolah->child);

                // Cek dulu, kalau belum ada baru create
                $customer_order = CustomerOrder::where('customer_id', $customer->id)->first();

                if (!$customer_order) {
                    $customer_order = CustomerOrder::create([
                        'nomor'            => $this->generate_nomor(),
                        'tanggal'          => now(),
                        'tanggal_deadline' => now(),
                        'customer_id'      => $customer->id,
                        'catatan'          => $sekolah->catatan ?? null,
                        'jumlah_pria'      => $jumlah_pria,
                        'jumlah_wanita'    => $jumlah_wanita,
                        'jumlah_siswa'     => $jumlah_siswa,
                    ]);
                }





                foreach ($sekolah->child as $key => $child) {
                    $siswa =  Siswa::firstOrCreate([
                        'id_sekolah' => $customer->id,
                        'nama' => $child->nama_siswa,
                        'nama_lengkap' => $child->nama_siswa,
                        'jenis_kelamin' => $child->jenis_kelamin,
                        'tingkat_kelas' => $child->kelas,
                    ]);



                    // MULAI DARI SINI 
                    // TO DO

                    $isJilbab = strtoupper(trim($child->jilbab ?? '')) === 'YA';

                    CustomerOrderSiswa::firstOrCreate(
                        [
                            'customer_order_id' => $customer_order->id,
                            'siswa_id'          => $siswa->id,
                        ],
                        [
                            'ukuran_baju'       => $child->ukuran_baju,
                            'keterangan_baju'   => $child->lengan_baju,
                            'model_rok_celana' => $child->model_rok_celana,

                            'ukuran_celana'     => strtoupper($child->jenis_kelamin) === 'L'
                                ? $child->ukuran_celana_rok
                                : null,
                            'keterangan_celana' => strtoupper($child->jenis_kelamin) === 'L'
                                ? $child->celana
                                : null,

                            'ukuran_rok'        => strtoupper($child->jenis_kelamin) === 'P'
                                ? $child->ukuran_celana_rok
                                : null,
                            'keterangan_rok'    => strtoupper($child->jenis_kelamin) === 'P'
                                ? $child->rok
                                : null,

                            'ukuran_sepatu'     => $child->ukuran_sepatu,

                            'is_sabuk'          => true,
                            'is_jilbab'         => $isJilbab,
                            'is_topi'           => !$isJilbab, // Jika mendapat jilbab maka tidak mendapat topi
                            'is_kaos_kaki'      => true,
                            'is_dasi'           => true,
                            'is_tas'            => true,
                        ]
                    );


                    // === GROUP id_barang -> qty ===
                    $groupedBarang = collect($child->barang)->groupBy('id_barang');

                    foreach ($groupedBarang as $id_barang => $items) {
                        $old_barang = Barang::findOrFail($id_barang);
                        $qty = $items->count(); // jumlah kemunculan id_barang yang sama = qty

                        CustomerOrderBarang::updateOrCreate(
                            [
                                'customer_order_id' => $customer_order->id,
                                'barang_id'         => $old_barang->id,
                                'parent_id'         => null,
                            ],
                            [
                                'qty'    => $qty,
                                'harga'  => $old_barang->harga ?? 0,
                                'satuan' => $old_barang->satuan ?? null,
                            ]
                        );
                    }



                    // CustomerOrderSiswa::

                    // SAMPAI DARI SINI 

                    foreach ($child->barang as $key => $barang) {
                        $old_barang = Barang::findOrFail($barang->id_barang);


                        CustomerOrderSiswaItem::firstOrCreate([
                            'siswa_id' => $siswa->id,
                            'customer_order_id' => $customer_order->id,
                            'barang_id' => $old_barang->id
                        ]);
                        # code...
                    }
                }
                print_r([$sekolah->nama_sekolah]);
                # code...
            }


            DB::table('customer_order_siswas')
                ->whereIn('siswa_id', function ($query) {
                    $query->select('id')
                        ->from('siswas')
                        ->where('jenis_kelamin', 'L')
                        ->whereBetween('tingkat_kelas', [1, 6]);
                })->update([
                    'keterangan_baju' => 'Pendek'
                ]);



            DB::commit();
        } catch (\Throwable $th) {

            // DB::commit();
            DB::rollback();
            throw $th;
        }
    }

    private function generate_nomor(string $prefix = 'CO'): string
    {
        $last = CustomerOrder::withTrashed()->where('nomor', 'like', $prefix.'%')->orderBy('nomor', 'desc')->value('nomor');
        $seq = 1;
        if ($last && preg_match('/-(\d{4})$/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }


}
