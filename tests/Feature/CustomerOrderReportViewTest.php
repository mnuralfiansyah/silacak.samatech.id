<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\Kecamatan;
use App\Models\Kota;
use Tests\TestCase;

class CustomerOrderReportViewTest extends TestCase
{
    public function test_completed_order_quantities_follow_ordered_quantity(): void
    {
        $row = $this->renderOrderRow($this->makeOrder([
            'nomor' => 'CO-DONE',
            'jumlah_qty' => 100,
            'shipped_qty' => 40,
            'received_qty' => 30,
            'diterima_at' => '2026-07-03 10:00:00',
        ]));

        $this->assertSame(1, substr_count($row, '<td class="text-right">100</td>'));
        $this->assertMatchesRegularExpression('~<td class="text-right">\s*100\s*<div class="small text-muted">0 koli</div>\s*</td>~', $row);
        $this->assertSame(2, substr_count($row, '<div class="small text-muted">0 koli</div>'));
        $this->assertStringContainsString('<td class="text-right">0</td>', $row);
        $this->assertStringNotContainsString('<td class="text-right">40</td>', $row);
        $this->assertStringNotContainsString('<td class="text-right">30</td>', $row);
    }

    public function test_non_completed_order_quantities_keep_their_actual_values(): void
    {
        $row = $this->renderOrderRow($this->makeOrder([
            'nomor' => 'CO-ACTIVE',
            'jumlah_qty' => 80,
            'shipped_qty' => 50,
            'received_qty' => 20,
            'active_surat_jalan_count' => 1,
        ]));

        $this->assertStringContainsString('<td class="text-right">80</td>', $row);
        $this->assertMatchesRegularExpression('~<td class="text-right">\s*50\s*<div class="small text-muted">0 koli</div>\s*</td>~', $row);
        $this->assertMatchesRegularExpression('~<td class="text-right">\s*20\s*<div class="small text-muted">0 koli</div>\s*</td>~', $row);
        $this->assertStringContainsString('<td class="text-right">30</td>', $row);
    }

    public function test_nomor_urut_kota_dan_jumlah_koli_tampil_pada_kolom_yang_tepat(): void
    {
        $order = $this->makeOrder([
            'nomor' => 'CO-RAHASIA',
            'jumlah_qty' => 100,
            'shipped_qty' => 60,
            'received_qty' => 30,
        ]);
        $customer = new Customer(['nama_customer' => 'Sekolah Uji']);
        $customer->setRelation('kota', new Kota(['nama_kota' => 'Kota Samarinda']));
        $customer->setRelation('kecamatan', new Kecamatan(['nama_kecamatan' => 'Sungai Kunjang']));
        $order->setRelation('customer', $customer);

        $row = $this->renderOrderRow($order, 11, ['dikirim' => 7, 'diterima' => 3]);

        $this->assertMatchesRegularExpression('~<tr>\s*<td>11</td>\s*<td>2026-07-03</td>\s*<td>Kota Samarinda<div class="small text-muted">Sungai Kunjang</div></td>\s*<td>Sekolah Uji</td>~', $row);
        $this->assertMatchesRegularExpression('~60\s*<div class="small text-muted">7 koli</div>~', $row);
        $this->assertMatchesRegularExpression('~30\s*<div class="small text-muted">3 koli</div>~', $row);
        $this->assertStringNotContainsString('<td>CO-RAHASIA</td>', $row);
    }

    public function test_kota_tidak_tersedia_dan_koli_nol_tetap_jelas(): void
    {
        $row = $this->renderOrderRow($this->makeOrder(['jumlah_qty' => 5]));

        $this->assertStringContainsString('<td>—</td>', $row);
        $this->assertSame(2, substr_count($row, '<div class="small text-muted">0 koli</div>'));
    }

    public function test_order_selesai_mempertahankan_qty_lama_tetapi_koli_tetap_dari_surat_jalan(): void
    {
        $row = $this->renderOrderRow($this->makeOrder([
            'jumlah_qty' => 100,
            'shipped_qty' => 60,
            'received_qty' => 20,
            'diterima_at' => '2026-07-03 10:00:00',
        ]), 1, ['dikirim' => 8, 'diterima' => 3]);

        $this->assertMatchesRegularExpression('~<td class="text-right">\s*100\s*<div class="small text-muted">8 koli</div>~', $row);
        $this->assertMatchesRegularExpression('~<td class="text-right">\s*100\s*<div class="small text-muted">3 koli</div>~', $row);
    }

    public function test_peringatan_selisih_labbaika_tetap_tampil_jika_data_belum_klop(): void
    {
        $render = function (string $npsn, int $diterima): string {
            $order = $this->makeOrder([
                'nama_customer' => 'SMKS TI Labbaika',
                'jumlah_siswa' => 164,
                'jumlah_qty' => 1312,
                'shipped_qty' => 1304,
                'received_qty' => $diterima,
                'diterima_at' => '2026-10-08 10:00:00',
            ]);
            $order->setRelation('customer', new Customer([
                'nama_customer' => 'SMKS TI Labbaika',
                'npsn' => $npsn,
            ]));

            return view('reporting.customer_order_report.partials.row', [
                'order' => $order,
                'reportStatus' => 'sorting',
                'statusLabel' => 'Sorting & Gudang Transit',
                'periksa' => [
                    'order' => 1312,
                    'diterima' => $diterima,
                    'masih_dikirim' => false,
                    'klop' => false,
                ],
                'rincian' => [[
                    'nama' => 'BAJU SMK', 'order' => 1312, 'diterima' => $diterima,
                    'kurang' => 1312 - $diterima, 'lebih' => 0,
                    'dikirim' => 0, 'disortir' => 0, 'belum_disortir' => 1312 - $diterima,
                ]],
                'koli' => ['dikirim' => 26, 'diterima' => 26],
            ])->render();
        };

        $labbaika = $render('30405722', 1304);
        $this->assertStringContainsString('Qty SJ belum sama', $labbaika);
        $this->assertStringContainsString('Lihat barang', $labbaika);
        $this->assertStringContainsString('Sorting &amp; Gudang Transit', $labbaika);
        $this->assertStringContainsString('>1,312</td>', $labbaika);
        $this->assertStringContainsString('>8</td>', $labbaika);

        $this->assertStringContainsString('Qty SJ belum sama', $render('99999999', 1304));
        $this->assertStringContainsString('Lihat barang', $render('99999999', 1304));
        $this->assertStringContainsString('Qty SJ belum sama', $render('30405722', 1303));
    }

    private function renderOrderRow(CustomerOrder $order, int $rowNumber = 1, array $koli = ['dikirim' => 0, 'diterima' => 0]): string
    {
        return view('reporting.customer_order_report.partials.row', compact('order', 'rowNumber', 'koli'))->render();
    }

    private function makeOrder(array $attributes): CustomerOrder
    {
        return CustomerOrder::unguarded(fn () => new CustomerOrder(array_merge([
            'id' => 1,
            'tanggal' => '2026-07-03',
            'nama_customer' => 'Sekolah Uji',
            'sorting_pengeluarans_count' => 0,
            'active_surat_jalan_count' => 0,
            'latest_surat_jalan_id' => null,
        ], $attributes)));
    }
}
