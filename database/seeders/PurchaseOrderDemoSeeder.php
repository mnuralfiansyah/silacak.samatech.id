<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Models\Vendor;
use App\Models\Barang;
use App\Models\BarangVarian;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderBarang;

class PurchaseOrderDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $vendor = Vendor::where('kode_vendor', 'VND-ALPHA')->first() ?? Vendor::first();
            if (!$vendor) {
                $vendor = Vendor::create(['kode_vendor' => 'VND-DEMO', 'nama_vendor' => 'PT Demo Vendor']);
            }

            $brg1 = Barang::where('kode_barang', 'BRG-001')->first(); // non-varian
            $brg3 = Barang::where('kode_barang', 'BRG-003')->first(); // varian
            $v3s  = BarangVarian::where('barang_id', optional($brg3)->id)->orderBy('id')->take(2)->get();

            // Safety: ensure items exist
            if (!$brg1) {
                $brg1 = Barang::create(['kode_barang' => 'BRG-001', 'barcode_barang' => 'BRG001', 'nama_barang' => 'Barang Non Varian A', 'satuan' => 'pcs']);
            }
            if (!$brg3) {
                $brg3 = Barang::create(['kode_barang' => 'BRG-003', 'barcode_barang' => 'BRG003', 'nama_barang' => 'Barang Varian C', 'satuan' => 'pcs']);
            }
            if ($v3s->count() < 2) {
                $need = 2 - $v3s->count();
                for ($i = 0; $i < $need; $i++) {
                    $v = BarangVarian::create([
                        'barang_id' => $brg3->id,
                        'nama_varian' => 'C-Varian-' . ($i + 1),
                        'barcode_varian' => 'V-BRG003-' . ($i + 1),
                    ]);
                    $v3s->push($v);
                }
            }

            // Create a verified, not finished PO with 1 non-varian item and 1 varian item
            $nomor = 'PO-DEMO-001';
            $tanggal = Carbon::now()->toDateString();
            $po = PurchaseOrder::updateOrCreate(
                ['nomor' => $nomor],
                [
                    'tanggal'      => $tanggal,
                    'vendor_id'    => $vendor->id,
                    'is_verified'  => true,
                    'is_selesai'   => false,
                    'catatan'      => 'PO demo untuk uji Receiving',
                ]
            );

            // Cleanup existing items
            $po->barangs()->delete();

            // 1) Non-varian item: BRG-001 qty 5
            $parent1 = PurchaseOrderBarang::create([
                'purchase_order_id' => $po->id,
                'barang_id'         => $brg1->id,
                'barang_varian_id'  => null,
                'parent_id'         => null,
                'qty'               => 5,
                'satuan'            => $brg1->satuan,
                'harga'             => 0,
            ]);

            // 2) Varian item: BRG-003 variants: qty 2 and 3 (sum 5)
            $parent2 = PurchaseOrderBarang::create([
                'purchase_order_id' => $po->id,
                'barang_id'         => $brg3->id,
                'barang_varian_id'  => null,
                'parent_id'         => null,
                'qty'               => 5, // sum children
                'satuan'            => $brg3->satuan,
                'harga'             => 0,
            ]);

            $qtys = [2, 3];
            foreach ($v3s->take(2)->values() as $i => $var) {
                PurchaseOrderBarang::create([
                    'purchase_order_id' => $po->id,
                    'barang_id'         => $brg3->id,
                    'barang_varian_id'  => $var->id,
                    'parent_id'         => $parent2->id,
                    'qty'               => $qtys[$i] ?? 1,
                    'satuan'            => $brg3->satuan,
                    'harga'             => 0,
                ]);
            }

            // jumlah qty = sum(root qty)
            $totalQty = $po->barangs()->whereNull('parent_id')->sum('qty');
            $po->update(['jumlah_qty' => $totalQty]);

            // Optional: second PO for another vendor (won't show for Alpha)
            $vendorBeta = Vendor::where('kode_vendor', 'VND-BETA')->first();
            if ($vendorBeta) {
                $po2 = PurchaseOrder::updateOrCreate(
                    ['nomor' => 'PO-DEMO-002'],
                    [
                        'tanggal'      => $tanggal,
                        'vendor_id'    => $vendorBeta->id,
                        'is_verified'  => true,
                        'is_selesai'   => false,
                        'catatan'      => 'PO demo 2',
                        'jumlah_qty'   => 3,
                    ]
                );

                // one simple non-varian item
                $po2->barangs()->delete();
                PurchaseOrderBarang::create([
                    'purchase_order_id' => $po2->id,
                    'barang_id'         => $brg1->id,
                    'qty'               => 3,
                    'satuan'            => $brg1->satuan,
                    'harga'             => 0,
                ]);
            }
        });
    }
}

