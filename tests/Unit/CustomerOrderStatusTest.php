<?php

namespace Tests\Unit;

use App\Models\CustomerOrder;
use Tests\TestCase;

class CustomerOrderStatusTest extends TestCase
{
    public function test_order_waits_for_sorting_when_no_outbound_activity_exists(): void
    {
        $order = $this->makeOrder();

        $this->assertSame('menunggu_sorting', $order->status_order);
        $this->assertSame('Menunggu Sorting', $order->status_order_label);
    }

    public function test_order_is_sorting_after_at_least_one_item_is_sorted(): void
    {
        $order = $this->makeOrder(sortingCount: 1);

        $this->assertSame('sorting', $order->status_order);
        $this->assertSame('Sorting', $order->status_order_label);
    }

    public function test_surat_jalan_takes_priority_over_sorting(): void
    {
        $order = $this->makeOrder(sortingCount: 2, suratJalanCount: 1);

        $this->assertSame('proses_kirim', $order->status_order);
        $this->assertSame('Proses Kirim', $order->status_order_label);
    }

    public function test_manual_delivery_completion_is_the_final_status(): void
    {
        $order = $this->makeOrder(
            sortingCount: 2,
            suratJalanCount: 1,
            diterimaAt: '2026-06-28 10:00:00'
        );

        $this->assertSame('selesai', $order->status_order);
        $this->assertSame('Selesai', $order->status_order_label);
    }

    private function makeOrder(
        int $sortingCount = 0,
        int $suratJalanCount = 0,
        ?string $diterimaAt = null
    ): CustomerOrder {
        return CustomerOrder::unguarded(fn () => new CustomerOrder([
            'id' => 1,
            'sorting_pengeluarans_count' => $sortingCount,
            'active_surat_jalan_count' => $suratJalanCount,
            'diterima_at' => $diterimaAt,
        ]));
    }
}
