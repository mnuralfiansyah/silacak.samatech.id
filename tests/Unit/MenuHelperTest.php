<?php

namespace Tests\Unit;

use App\Helpers\MenuHelper;
use PHPUnit\Framework\TestCase;

class MenuHelperTest extends TestCase
{
    public function test_hanya_laporan_po_vendor_yang_aktif_di_halaman_po(): void
    {
        foreach (['reports.purchase_order_receiving', 'reports.purchase_order_receiving.show'] as $currentRoute) {
            $this->assertTrue(MenuHelper::isSubmenuActive('reports.purchase_order_receiving', $currentRoute));
            $this->assertFalse(MenuHelper::isSubmenuActive('reports.customer_order', $currentRoute));
            $this->assertFalse(MenuHelper::isSubmenuActive('laporan_progres.index', $currentRoute));
        }
    }

    public function test_laporan_order_sekolah_dan_halaman_resource_tetap_aktif_pada_rute_masing_masing(): void
    {
        foreach (['reports.customer_order', 'reports.customer_order.export'] as $currentRoute) {
            $this->assertTrue(MenuHelper::isSubmenuActive('reports.customer_order', $currentRoute));
            $this->assertFalse(MenuHelper::isSubmenuActive('reports.purchase_order_receiving', $currentRoute));
        }

        $this->assertTrue(MenuHelper::isSubmenuActive('customer_orders.index', 'customer_orders.show'));
        $this->assertTrue(MenuHelper::isSubmenuActive('customer_orders.index', 'customer_orders.edit'));
        $this->assertTrue(MenuHelper::isSubmenuActive('laporan_progres.index', 'laporan_progres.index'));
        $this->assertFalse(MenuHelper::isSubmenuActive('reports.customer_order', null));
    }
}
