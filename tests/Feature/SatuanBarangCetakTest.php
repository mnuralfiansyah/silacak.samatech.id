<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Customer;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderBarang;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;
use Tests\TestCase;

class SatuanBarangCetakTest extends TestCase
{
    use RefreshDatabase;

    public function test_sembilan_pdf_valid_untuk_satuan_lama_kosong_dan_barang_tidak_tersedia(): void
    {
        foreach (['pasang', null, 'pasang & set <lama>'] as $unit) {
            $barang = (new Barang)->forceFill(['id' => 1, 'kode_barang' => 'PDF-SAT', 'nama_barang' => 'Sepatu', 'satuan' => 'unit']);
            $barang->setRelation('spesifikasis', collect())->setRelation('media', collect());
            $parent = (new PurchaseOrderBarang)->forceFill(['id' => 1, 'qty' => 2, 'harga' => 100, 'satuan' => $unit]);
            $child = (new PurchaseOrderBarang)->forceFill(['id' => 2, 'parent_id' => 1, 'qty' => 2, 'harga' => 100, 'satuan' => $unit]);
            foreach ([$parent, $child] as $item) {
                $item->setRelation('barang', $unit === null ? null : $barang)
                    ->setRelation('varianBarang', null)->setRelation('children', collect());
            }
            $parent->setRelation('children', collect([$child]));
            $items = collect([$parent, $child]);
            $header = (new PurchaseOrder)->forceFill(['id' => 1, 'nomor' => 'PDF-SAT', 'tanggal' => '2026-12-05', 'rincian_koli' => '1 koli']);
            $header->setRelation('items', $items)->setRelation('barangs', $items)->setRelation('images', collect())
                ->setRelation('vendor', null)->setRelation('customer', new Customer)->setRelation('customerOrder', null);
            $data = ['po' => $header, 'rcv' => $header, 'co' => $header, 'out' => $header, 'sj' => $header,
                'outs' => collect([$header]), 'allBarangs' => $items, 'selectedCategoryLabels' => collect(),
                'jumlah_pria' => 0, 'jumlah_wanita' => 0, 'jumlah_siswa' => 0];
            foreach ([
                'inbound.purchase_orders.pdf', 'inbound.receiving_barangs.pdf', 'inbound.ekstra_orders.pdf',
                'outbound.customer_orders.pdf', 'outbound.pengeluaran_barangs.cetak', 'outbound.pengeluaran_barangs.pdf',
                'outbound.surat_jalan_customers.pdf', 'pindah_antar_gudang.pengeluaran_antar_gudang.pdf',
                'pindah_antar_gudang.penerimaan_antar_gudang.pdf',
            ] as $view) {
                $html = view($view, $data)->render();
                if ($unit !== null) {
                    $this->assertStringContainsString(e($unit), $html, $view);
                    $this->assertStringNotContainsString('<lama>', $html, $view);
                }
                $pdf = Pdf::loadHTML($html)->setOptions(['isPhpEnabled' => true])->output();
                $this->assertStringStartsWith('%PDF-', $pdf, $view);
                $this->assertGreaterThan(0, (new Fpdi)->setSourceFile(StreamReader::createByString($pdf)), $view);
            }
        }
    }
}
