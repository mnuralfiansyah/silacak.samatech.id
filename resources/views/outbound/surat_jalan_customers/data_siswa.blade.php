<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Jalan Customer</title>

    <style>
        @page data_siswa_page {
            size: A4 landscape;
        }

        .data-siswa-wrapper {
            page: data_siswa_page;
        }
    </style>

    <style>
        @page {
            margin: 15px 3px 28px;
        }

        .ttd-row {
            page-break-inside: avoid;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #000;
            line-height: 1.4;
            margin: 0;
        }

        .header {
            text-align: center;
            margin-bottom: 12px;
            padding-bottom: 8px;
            border-bottom: 2px solid #000;
        }

        .company-name {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .company-info {
            font-size: 14px;
            line-height: 1.3;
        }

        .title {
            text-align: right;
            font-size: 12px;
            font-weight: bold;
            margin: 10px 0 5px 0;
        }

        .info {
            margin-bottom: 12px;
        }

        .info table {
            width: 100%;
            border-collapse: collapse;
        }

        .info td {
            border: none;
            padding: 2px 0;
            font-size: 11px;
        }

        .info .label {
            width: 160px;
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 8px 0;
        }

        th {
            background: #ddd2d2;
            color: #000000;
            padding: 6px 8px;
            font-size: 12px;
            font-weight: bold;
            text-align: left;
            border: 1px solid #000;
        }

        td {
            border: 1px solid #000;
            padding: 5px 8px;
            font-size: 11px;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .content {
            padding-bottom: 60px;
        }

        .footer {
            position: fixed;
            left: 20px;
            right: 20px;
            bottom: 10px;
            font-size: 10px;
            border-top: 1px solid #000;
            padding-top: 4px;
        }

        .pengeluaran-document .info td {
            padding: 0;
            font-size: 9px;
        }

        .pengeluaran-document .info .label {
            width: 140px;
        }

        .pengeluaran-document th {
            font-size: 14px;
        }

        .pengeluaran-document td {
            font-size: 12px;
        }

        .signature-table {
            page-break-inside: avoid;
            border: none !important;
            margin-top: 6px;
            text-align: center;
            font-size: 12px;
        }

        .signature-table tr,
        .signature-table td {
            page-break-inside: avoid;
            border: none !important;
        }

        .signature-table td {
            padding: 2px 4px;
        }

        .signature-table .signature-name {
            height: 30px;
            padding-top: 24px;
        }

        .summary-receiver-layout,
        .summary-receiver-layout>tbody>tr,
        .summary-receiver-layout>tbody>tr>td {
            page-break-inside: avoid;
            border: none !important;
        }

        .summary-receiver-layout {
            margin-top: 10px;
        }

        .summary-receiver-layout>tbody>tr>td {
            padding: 0 6px;
            vertical-align: top;
        }

        .summary-receiver-layout .info,
        .summary-receiver-layout .info table {
            margin: 0;
        }

        .receiver-signature-table {
            page-break-inside: avoid;
            border: 1px solid #000 !important;
            border-collapse: collapse;
            margin: 0 !important;
            text-align: center;
            font-size: 13px;
        }

        .receiver-signature-table tr,
        .receiver-signature-table td {
            page-break-inside: avoid;
            border: none !important;
        }

        .halaman-siswa table tr {
            page-break-inside: avoid;
        }

        .judul-halaman {
            text-align: center;
            margin: 0 0 6px 0;
        }
    </style>

    <style>
        .muted {
            color: #666;
        }
    </style>
</head>

<body>
    @if (!($onlyPengeluarans ?? false))
        <div class="surat-jalan-document data-siswa-wrapper">

            <div class="content">
                <div>
                    @if ($outs->isNotEmpty())
                        @php
                            /* Kapasitas baris per halaman. */
                            /* Halaman terakhir lebih sedikit karena dipakai blok tanda tangan. */
                            $perHalaman = 20;
                            $perHalamanTtd = 18;

                            $semuaSiswa = collect($data_siswas)->values();
                            $total = $semuaSiswa->count();

                            /* Halaman depan diisi sepenuh mungkin (maks 25). */
                            /* Halaman terakhir menampung sisanya (maks 18, minimal 1). */
                            $kapasitas = [];
                            $sisa = $total;

                            while ($sisa > 0) {
                                if ($sisa <= $perHalamanTtd) {
                                    $kapasitas[] = $sisa;
                                    break;
                                }

                                $ambil = min($perHalaman, $sisa - 1);
                                $kapasitas[] = $ambil;
                                $sisa -= $ambil;
                            }

                            if (count($kapasitas) === 0) {
                                $kapasitas = [0];
                            }

                            /* Potong koleksi sesuai kapasitas tiap halaman. */
                            $halamanSiswa = [];
                            $offset = 0;

                            foreach ($kapasitas as $jumlah) {
                                $halamanSiswa[] = [
                                    'nomor_awal' => $offset + 1,
                                    'items' => $semuaSiswa->slice($offset, $jumlah)->values(),
                                ];
                                $offset += $jumlah;
                            }
                        @endphp

                        @foreach ($halamanSiswa as $halaman)
                            <div class="halaman-siswa" style="{{ $loop->first ? '' : 'page-break-before: always;' }}">

                                <h1 class="judul-halaman">DATA SISWA - {{$out->customer->nama_customer}}</h1>

                                <table border="1" cellspacing="0" cellpadding="5">
                                    <thead>
                                        <tr>
                                            <th rowspan="2">No</th>
                                            <th rowspan="2">Nama Siswa</th>
                                            <th rowspan="2">JK</th>
                                            <th rowspan="2">Kelas</th>
                                            <th class="text-center" colspan="2">Baju</th>
                                            <th class="text-center" colspan="2">Celana</th>
                                            <th class="text-center" colspan="2">Rok</th>
                                            <th rowspan="2">Sepatu</th>
                                            <th rowspan="2">Sabuk</th>
                                            <th rowspan="2">Jilbab</th>
                                            <th rowspan="2">Topi</th>
                                            <th rowspan="2">Kaos<br>Kaki</th>
                                            <th rowspan="2">Dasi</th>
                                            <th rowspan="2">Tas</th>
                                            <th rowspan="2">Tanda Tangan</th>
                                        </tr>
                                        <tr>
                                            <th>Uk.</th>
                                            <th>Ket.</th>
                                            <th>Uk.</th>
                                            <th>Ket.</th>
                                            <th>Uk.</th>
                                            <th>Ket.</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        @foreach ($halaman['items'] as $siswa)
                                            <tr>
                                                <td>{{ $halaman['nomor_awal'] + $loop->index }}</td>
                                                <td style="text-align: left;">{{ $siswa->nama_siswa }}</td>
                                                <td class="text-center">{{ $siswa->jenis_kelamin }}</td>
                                                <td class="text-center">{{ $siswa->tingkat_kelas }}</td>
                                                <td class="text-center">{{ $siswa->ukuran_baju }}</td>
                                                <td class="text-center">{{ $siswa->keterangan_baju }}</td>
                                                <td class="text-center">{{ $siswa->ukuran_celana ?? '-' }}</td>
                                                <td class="text-center">{{ $siswa->keterangan_celana ?? '-' }}</td>
                                                <td class="text-center">{{ $siswa->ukuran_rok ?? '-' }}</td>
                                                <td class="text-center">{{ $siswa->keterangan_rok ?? '-' }}</td>
                                                <td class="text-center">{{ $siswa->ukuran_sepatu }}</td>
                                                <td class="text-center">{{ $siswa->is_sabuk == 1 ? 'V' : '-' }}</td>
                                                <td class="text-center">{{ $siswa->is_jilbab == 1 ? 'V' : '-' }}</td>
                                                <td class="text-center">{{ $siswa->is_topi == 1 ? 'V' : '-' }}</td>
                                                <td class="text-center">{{ $siswa->is_kaos_kaki == 1 ? 'V' : '-' }}</td>
                                                <td class="text-center">{{ $siswa->is_dasi == 1 ? 'V' : '-' }}</td>
                                                <td class="text-center">{{ $siswa->is_tas == 1 ? 'V' : '-' }}</td>
                                                <td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>

                                @if ($loop->last)
                                    <table align="right" class="signature-table" width="100%" border="0"
                                        cellspacing="0" cellpadding="0">
                                        <tr>
                                            <td width="20%"></td>
                                            <td width="20%"></td>
                                            <td width="20%"></td>
                                            <td width="40%"><strong>Mengetahui</strong></td>
                                        </tr>
                                        <tr>
                                            <td class="signature-name"></td>
                                            <td class="signature-name"></td>
                                            <td class="signature-name"></td>
                                            <td class="signature-name">(................................) <br> Kepala Sekolah</td>
                                        </tr>
                                    </table>
                                @endif
                            </div>
                        @endforeach
                    @else
                        <div class="muted" style="margin-top:8px;">Pengeluaran terkait tidak ditemukan.</div>
                    @endif
                </div>
            </div>

        </div>
    @endif

    {{-- Nomor halaman dicetak dompdf per dokumen ini sendiri, rata tengah di bawah. --}}
    <script type="text/php">
if (isset($pdf)) {
    $pdf->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) {
        $font = $fontMetrics->get_font("Arial", "normal");
        $size = 9;
        $text = "Halaman " . $pageNumber . " dari " . $pageCount;
        $width = $fontMetrics->get_text_width($text, $font, $size);
        $x = ($canvas->get_width() - $width) / 2;
        $y = $canvas->get_height() - 16;

        $canvas->text($x, $y, $text, $font, $size, [0, 0, 0]);
    });
}
</script>

</body>

</html>