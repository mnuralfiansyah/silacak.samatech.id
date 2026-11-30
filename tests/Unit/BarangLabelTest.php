<?php

namespace Tests\Unit;

use App\Support\BarangLabel;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Tests\TestCase;

class BarangLabelTest extends TestCase
{
    public function test_short_name_keeps_maximum_font_size(): void
    {
        $label = BarangLabel::tataLetak('BAJU OLAHRAGA - S - SMPN 1 LAHEI', 50, 20);

        $this->assertSame(BarangLabel::FONT_MAKS_PT, $label['fontPt']);
    }

    public function test_long_name_shrinks_font_so_it_fits(): void
    {
        $label = BarangLabel::tataLetak('CELANA OLAHRAGA - 5XL - MAN BARITO UTARA PLUS KETERAMPILAN', 50, 20);

        $this->assertLessThan(BarangLabel::FONT_MAKS_PT, $label['fontPt']);
        $this->assertGreaterThanOrEqual(BarangLabel::FONT_MIN_PT, $label['fontPt']);
    }

    public function test_dash_separator_sticks_to_previous_word(): void
    {
        $label = BarangLabel::tataLetak('BAJU  OLAHRAGA - S - SMPN 1 LAHEI ', 50, 20);

        $this->assertSame("BAJU OLAHRAGA\u{00A0}- S\u{00A0}- SMPN 1 LAHEI", $label['nama']);
    }

    public function test_qr_uses_highest_error_correction_without_growing_the_matrix(): void
    {
        // Kode pendek: level H tetap 21 modul
        $this->assertSame(
            (string) QrCode::format('svg')->size(210)->margin(0)->errorCorrection('H')->generate('OL-1384'),
            $this->svgDari(BarangLabel::qrSvgDataUri('OL-1384'))
        );

        // 30 karakter: Q/H akan menambah modul (25 -> 29), jadi turun ke M
        $kodePanjang = 'BRG-2026-0001-SERAGAM-SMPN1LAH';
        $this->assertSame(
            (string) QrCode::format('svg')->size(250)->margin(0)->errorCorrection('M')->generate($kodePanjang),
            $this->svgDari(BarangLabel::qrSvgDataUri($kodePanjang))
        );
    }

    private function svgDari(string $dataUri): string
    {
        $prefix = 'data:image/svg+xml;base64,';
        $this->assertStringStartsWith($prefix, $dataUri);

        return base64_decode(substr($dataUri, strlen($prefix)));
    }
}
