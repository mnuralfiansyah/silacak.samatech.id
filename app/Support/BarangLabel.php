<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Dompdf\Dompdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * Isi label barcode barang (PDF DomPDF): QR vektor dan nama barang
 * yang ukuran fontnya menyesuaikan panjang nama.
 */
class BarangLabel
{
    public const FONT_MAKS_PT = 11.0;
    public const FONT_MIN_PT = 6.0;
    public const LINE_HEIGHT = 1.1;

    /**
     * Tata letak satu label (semua dalam mm) + ukuran font nama barang.
     *
     * | margin kiri | nama barang | jarak | QR | margin kanan |
     */
    public static function tataLetak(string $namaBarang, float $lebarMm, float $tinggiMm): array
    {
        $qrMm = round(min($tinggiMm * 0.45, $lebarMm * 0.3), 1);
        $kiriMm = 2.0;
        $jarakMm = 2.0;
        $kananMm = 3.0;
        $atasBawahMm = 1.5;

        $kolomQrMm = $jarakMm + $qrMm + $kananMm;
        $namaLebarMm = $lebarMm - $kolomQrMm - $kiriMm;
        $namaTinggiMm = $tinggiMm - 2 * $atasBawahMm;

        // " - " ditempel ke kata sebelumnya (spasi tak-putus) supaya baris tidak diawali "-"
        $nama = trim(preg_replace('/\s+/u', ' ', $namaBarang));
        $nama = preg_replace('/ - /u', "\u{00A0}- ", $nama);

        return [
            'qrMm' => $qrMm,
            'kiriMm' => $kiriMm,
            'jarakMm' => $jarakMm,
            'kolomQrMm' => $kolomQrMm,
            'nama' => $nama,
            'fontPt' => self::ukuranFontNama($nama, $namaLebarMm, $namaTinggiMm),
            'lineHeight' => self::LINE_HEIGHT,
        ];
    }

    /**
     * Ukuran font terbesar (maks 11pt) agar nama muat di kotak lebar x tinggi
     * tanpa memotong kata. Lebar teks diukur dengan metrik font DomPDF sendiri
     * (Helvetica-Bold; Arial tidak ada di DomPDF dan ukurannya memang sama).
     */
    public static function ukuranFontNama(string $nama, float $lebarMm, float $tinggiMm): float
    {
        $metrik = (new Dompdf())->getFontMetrics();
        $font = $metrik->getFont('Helvetica', 'bold');
        $lebarPt = $lebarMm * 72 / 25.4 * 0.97; // cadangan 3% untuk pembulatan DomPDF
        $tinggiPt = $tinggiMm * 72 / 25.4;
        $kata = explode(' ', $nama);

        for ($pt = self::FONT_MAKS_PT; $pt >= self::FONT_MIN_PT; $pt -= 0.25) {
            $spasi = $metrik->getTextWidth(' ', $font, $pt);
            $jumlahBaris = 0;
            $lebarBaris = 0.0;

            foreach ($kata as $k) {
                $w = $metrik->getTextWidth($k, $font, $pt);
                if ($w > $lebarPt) {
                    continue 2; // satu kata pun tidak muat: kecilkan font
                }
                if ($jumlahBaris > 0 && $lebarBaris + $spasi + $w <= $lebarPt) {
                    $lebarBaris += $spasi + $w;
                } else {
                    $jumlahBaris++;
                    $lebarBaris = $w;
                }
            }

            if ($jumlahBaris * self::LINE_HEIGHT * $metrik->getFontHeight($font, $pt) <= $tinggiPt) {
                return $pt;
            }
        }

        // Nama ekstrem panjang: pakai font minimum, sisanya dipotong oleh label
        return self::FONT_MIN_PT;
    }

    /**
     * QR sebagai SVG (vektor) dalam data URI, sehingga tepinya tetap tajam di
     * resolusi printer berapa pun. Koreksi error dipilih setinggi mungkin
     * selama jumlah modul tidak bertambah, jadi kotak QR tidak makin kecil.
     */
    public static function qrSvgDataUri(string $data): string
    {
        $jumlahModul = fn (string $level) => Encoder::encode($data, ErrorCorrectionLevel::valueOf($level))
            ->getMatrix()
            ->getWidth();

        $modulMinimum = $jumlahModul('L');
        $level = collect(['H', 'Q', 'M'])->first(fn ($l) => $jumlahModul($l) === $modulMinimum) ?? 'L';

        $svg = QrCode::format('svg')
            ->size($modulMinimum * 10) // 10 unit per modul: semua koordinat bulat
            ->margin(0)
            ->errorCorrection($level)
            ->generate($data);

        return 'data:image/svg+xml;base64,' . base64_encode((string) $svg);
    }
}
