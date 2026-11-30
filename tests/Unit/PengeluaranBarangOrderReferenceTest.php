<?php

namespace Tests\Unit;

use App\Http\Controllers\Outbound\PengeluaranBarangController;
use App\Models\CustomerOrder;
use App\Models\CustomerOrderBarang;
use Illuminate\Http\Request;
use ReflectionMethod;
use Tests\TestCase;

class PengeluaranBarangOrderReferenceTest extends TestCase
{
    public function test_extra_barang_without_order_reference_is_allowed(): void
    {
        $order = $this->makeOrder();
        $request = Request::create('/', 'POST', [
            'items' => [[
                'barang_id' => 999,
                'qty' => 12,
            ]],
        ]);

        $this->assertNull($this->validateReferences($request, $order));
    }

    public function test_matching_parent_and_variant_references_are_allowed(): void
    {
        $order = $this->makeOrder();
        $request = Request::create('/', 'POST', [
            'items' => [[
                'barang_id' => 10,
                'customer_order_barang_id' => 101,
                'varian' => [[
                    'barang_id' => 10,
                    'barang_varian_id' => 1001,
                    'customer_order_barang_id' => 102,
                ]],
            ]],
        ]);

        $this->assertNull($this->validateReferences($request, $order));
    }

    public function test_reference_from_a_different_order_item_is_rejected(): void
    {
        $order = $this->makeOrder();
        $request = Request::create('/', 'POST', [
            'items' => [[
                'barang_id' => 999,
                'customer_order_barang_id' => 101,
            ]],
        ]);

        $this->assertSame(
            'Referensi barang tidak sesuai dengan Sekolah Order terpilih.',
            $this->validateReferences($request, $order)
        );
    }

    public function test_quantity_up_to_the_remaining_order_is_allowed(): void
    {
        $order = $this->makeOrder();
        $request = Request::create('/', 'POST', [
            'items' => [[
                'barang_id' => 10,
                'qty' => 3,
                'customer_order_barang_id' => 101,
            ]],
        ]);

        $this->assertNull($this->validateRemainingQuantities(
            $request,
            $order,
            collect([101 => 2])
        ));
    }

    public function test_quantity_above_the_remaining_order_is_rejected(): void
    {
        $order = $this->makeOrder();
        $request = Request::create('/', 'POST', [
            'items' => [[
                'barang_id' => 10,
                'qty' => 4,
                'customer_order_barang_id' => 101,
            ]],
        ]);

        $this->assertSame(
            'Qty barang tersebut melebihi sisa order. Sisa yang belum dikeluarkan: 3.',
            $this->validateRemainingQuantities($request, $order, collect([101 => 2]))
        );
    }

    private function makeOrder(): CustomerOrder
    {
        $order = CustomerOrder::unguarded(fn () => new CustomerOrder(['id' => 1]));
        $root = CustomerOrderBarang::unguarded(fn () => new CustomerOrderBarang([
            'id' => 101,
            'customer_order_id' => 1,
            'barang_id' => 10,
            'parent_id' => null,
            'qty' => 5,
        ]));
        $variant = CustomerOrderBarang::unguarded(fn () => new CustomerOrderBarang([
            'id' => 102,
            'customer_order_id' => 1,
            'barang_id' => 10,
            'barang_varian_id' => 1001,
            'parent_id' => 101,
            'qty' => 5,
        ]));
        $order->setRelation('barangs', collect([$root, $variant]));

        return $order;
    }

    private function validateReferences(Request $request, ?CustomerOrder $order): ?string
    {
        $method = new ReflectionMethod(
            PengeluaranBarangController::class,
            'validateCustomerOrderItemReferences'
        );

        return $method->invoke(new PengeluaranBarangController(), $request, $order);
    }

    private function validateRemainingQuantities(
        Request $request,
        CustomerOrder $order,
        $issued
    ): ?string {
        $method = new ReflectionMethod(
            PengeluaranBarangController::class,
            'validateCustomerOrderRemainingQuantities'
        );

        return $method->invoke(new PengeluaranBarangController(), $request, $order, $issued);
    }
}
