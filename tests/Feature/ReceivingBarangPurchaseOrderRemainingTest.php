<?php

namespace Tests\Feature;

use App\Http\Controllers\Inbound\ReceivingBarangController;
use App\Models\Barang;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderBarang;
use App\Models\Receiving;
use App\Models\ReceivingBarang;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class ReceivingBarangPurchaseOrderRemainingTest extends TestCase
{
    use RefreshDatabase;

    public function test_po_items_use_remaining_qty_after_previous_receiving(): void
    {
        [$po] = $this->createPurchaseOrderWithReceiving(orderedQty: 25, receivedQty: 10);

        $response = (new ReceivingBarangController())
            ->ajaxPOItems(Request::create('/inbound/ajax/purchase-orders/' . $po->id . '/items'), $po->fresh());

        $payload = $response->getData(true);

        $this->assertCount(1, $payload['items']);
        $this->assertSame(15, $payload['items'][0]['qty']);
        $this->assertSame(25, $payload['items'][0]['qty_po']);
        $this->assertSame(10, $payload['items'][0]['qty_received']);
        $this->assertSame(15, $payload['items'][0]['qty_remaining']);
        $this->assertSame(25, $payload['items'][0]['order_qty']);
        $this->assertSame(10, $payload['items'][0]['received_qty']);
        $this->assertSame(15, $payload['items'][0]['remaining_qty']);
    }

    public function test_po_dropdown_exposes_remaining_qty_after_previous_receiving(): void
    {
        [$po, $vendor] = $this->createPurchaseOrderWithReceiving(orderedQty: 25, receivedQty: 10);

        $response = (new ReceivingBarangController())
            ->ajaxPOByVendor(Request::create('/inbound/ajax/purchase-orders/by-vendor', 'GET', [
                'vendor_id' => $vendor->id,
            ]));

        $payload = $response->getData(true);

        $this->assertCount(1, $payload);
        $this->assertSame($po->id, $payload[0]['id']);
        $this->assertSame(25, $payload[0]['jumlah_qty']);
        $this->assertSame(15, $payload[0]['sisa_qty']);
    }

    private function createPurchaseOrderWithReceiving(int $orderedQty, int $receivedQty): array
    {
        $vendor = Vendor::create([
            'kode_vendor' => 'V-001',
            'nama_vendor' => 'Vendor Test',
        ]);

        $barang = Barang::create([
            'kode_barang' => 'BRG-001',
            'nama_barang' => 'Barang Test',
            'satuan' => 'pcs',
        ]);

        $po = PurchaseOrder::create([
            'nomor' => 'PO-TEST-001',
            'tanggal' => '2026-08-04',
            'vendor_id' => $vendor->id,
            'jumlah_qty' => $orderedQty,
            'is_verified' => true,
            'is_selesai' => false,
        ]);

        $pob = PurchaseOrderBarang::create([
            'purchase_order_id' => $po->id,
            'barang_id' => $barang->id,
            'qty' => $orderedQty,
            'satuan' => 'pcs',
        ]);

        $receiving = Receiving::create([
            'nomor' => 'RCV-TEST-001',
            'purchase_order_id' => $po->id,
            'tanggal' => '2026-08-05',
            'vendor_id' => $vendor->id,
            'nama_vendor' => $vendor->nama_vendor,
            'gudang_id' => null,
        ]);

        ReceivingBarang::create([
            'receiving_id' => $receiving->id,
            'purchase_order_barang_id' => $pob->id,
            'barang_id' => $barang->id,
            'qty' => $receivedQty,
            'satuan' => 'pcs',
        ]);

        return [$po, $vendor, $barang, $pob, $receiving];
    }
}
