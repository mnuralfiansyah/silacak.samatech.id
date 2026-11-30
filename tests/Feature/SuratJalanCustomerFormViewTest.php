<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class SuratJalanCustomerFormViewTest extends TestCase
{
    public function test_create_form_calculates_readonly_jumlah_koli_from_pengeluarans(): void
    {
        Auth::setUser(new User);

        $html = view('outbound.surat_jalan_customers.create', [
            'customers' => collect(),
            'kurirs' => collect(),
            'errors' => new ViewErrorBag,
        ])->render();

        $this->assertMatchesRegularExpression(
            '/<input[^>]+id="jumlah_koli"[^>]+readonly>/',
            $html
        );
        $this->assertStringContainsString('function updateJumlahKoli()', $html);
        $this->assertStringContainsString('row.jumlah_koli || 0', $html);
    }

    public function test_create_form_disables_pengeluaran_already_used_by_other_surat_jalan(): void
    {
        Auth::setUser(new User);

        $html = view('outbound.surat_jalan_customers.create', [
            'customers' => collect(),
            'kurirs' => collect(),
            'errors' => new ViewErrorBag,
        ])->render();

        $this->assertStringContainsString('const isUsed = Boolean(suratJalan);', $html);
        $this->assertStringContainsString('const isChecked = !isUsed &&', $html);
        $this->assertStringContainsString("isUsed ? 'disabled' : ''", $html);
        $this->assertStringContainsString('Sudah dipakai di Surat Jalan', $html);
    }
}
