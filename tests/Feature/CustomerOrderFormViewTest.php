<?php

namespace Tests\Feature;

use App\Http\Controllers\Outbound\CustomerOrderController;
use App\Models\CustomerOrder;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ViewErrorBag;
use ReflectionMethod;
use Tests\TestCase;

class CustomerOrderFormViewTest extends TestCase
{
    public function test_create_form_contains_the_item_editor(): void
    {
        Auth::setUser(new User());

        $html = view('outbound.customer_orders.create', [
            'customers' => collect(),
            'errors' => new ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('id="barangModal"', $html);
        $this->assertStringContainsString('id="btn-open-modal"', $html);
        $this->assertStringContainsString('btn-remove-parent', $html);
        $this->assertStringContainsString('btn-remove-child', $html);
        $this->assertStringNotContainsString('const localBarangs', $html);
        $this->assertStringContainsString('const localData = lookupBarcodeLocally(code);', $html);
        $this->assertStringContainsString('const data = await lookupBarcodeFromServer(code);', $html);
        $this->assertStringContainsString('name="jumlah_pria"', $html);
        $this->assertStringContainsString('name="jumlah_wanita"', $html);
        $this->assertStringContainsString('name="jumlah_siswa"', $html);
        $this->assertStringContainsString('recalcJumlahSiswa()', $html);
        $this->assertLessThan(
            strpos($html, 'const data = await lookupBarcodeFromServer(code);'),
            strpos($html, 'const localData = lookupBarcodeLocally(code);')
        );
        $this->assertStringContainsString('name = \'items_json\'', $html);
        $this->assertStringContainsString('JSON.stringify(buildItemsPayload())', $html);
        $this->assertStringContainsString('hydrateInitialItems(initialItems);', $html);
    }

    public function test_edit_form_contains_existing_items_and_update_method(): void
    {
        Auth::setUser(new User());

        $co = CustomerOrder::unguarded(fn () => new CustomerOrder([
            'id' => 3,
            'nomor' => 'CO-3',
            'tanggal' => '2026-06-10',
            'customer_id' => 1,
            'jumlah_pria' => 12,
            'jumlah_wanita' => 13,
        ]));

        $html = view('outbound.customer_orders.edit', [
            'co' => $co,
            'customers' => collect(),
            'prefillItems' => [[
                'barang_id' => 9,
                'satuan' => 'PCS',
                'qty' => 0,
                'varian' => [[
                    'barang_id' => 9,
                    'barang_varian_id' => 91,
                    'satuan' => 'PCS',
                    'qty' => 4,
                ]],
                '__meta' => [
                    'barang_nama' => 'Barang Uji',
                    'kode' => 'BRG-9',
                    'barcode' => '899000000009',
                    'satuan' => 'PCS',
                    'has_variants' => 1,
                ],
                '__meta_var' => [[
                    'barcode' => '899000000091',
                    'label' => 'Ukuran 91',
                ]],
            ]],
            'errors' => new ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('name="_method" value="PUT"', $html);
        $this->assertStringContainsString('Barang Uji', $html);
        $this->assertStringContainsString('899000000009', $html);
        $this->assertStringContainsString('899000000091', $html);
        $this->assertStringContainsString('name="jumlah_pria" id="jumlah-pria" class="form-control"', $html);
        $this->assertStringContainsString('value="12"', $html);
        $this->assertStringContainsString('name="jumlah_wanita" id="jumlah-wanita" class="form-control"', $html);
        $this->assertStringContainsString('value="13"', $html);
        $this->assertStringContainsString('name="jumlah_siswa" id="jumlah-siswa" class="form-control"', $html);
        $this->assertStringContainsString('value="25"', $html);
        $this->assertStringContainsString('Simpan Perubahan', $html);
    }

    public function test_large_json_item_payload_is_restored_before_validation(): void
    {
        $items = [];
        for ($index = 1; $index <= 250; $index++) {
            $items[] = [
                'barang_id' => $index,
                'satuan' => 'PCS',
                'qty' => 1,
            ];
        }

        $request = Request::create('/', 'POST', [
            'items_json' => json_encode($items, JSON_THROW_ON_ERROR),
        ]);
        $method = new ReflectionMethod(CustomerOrderController::class, 'mergeJsonItems');
        $method->invoke(new CustomerOrderController(), $request);

        $this->assertCount(250, $request->input('items'));
        $this->assertSame(250, $request->input('items.249.barang_id'));
    }
}
