<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checklist Barang</title>
    <style>
        /* Margin bawah dilebihkan supaya isi halaman tidak menabrak footer tetap. */
        @page {
            margin: 1.2cm 1.2cm 1.8cm;
        }

        .checklist-barang-document {
            font-family: 'Times New Roman', Times, serif;
            font-size: 12px;
            color: #1a1a1a;

        }

        .checklist-barang-document p.cb-pernyataan {
            font-family: 'Times New Roman', Times, serif;
            text-align: justify;
            text-indent: 48px;
            /* ± 4 tab (1 tab ≈ 12px/0.5cm), sesuaikan selera */
            font-size: 14px;
            line-height: 1.4;
            color: #1a1a1a;
            margin: 14px 0 18px;
        }


        .checklist-barang-document .cb-kop {
            border-bottom: 3px solid #7a1f2b;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }

        .checklist-barang-document .cb-kop table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }

        .checklist-barang-document .cb-kop td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }

        .checklist-barang-document .cb-company-name {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 2px;
        }

        .checklist-barang-document .cb-company-info {
            font-size: 11px;
            line-height: 1.3;
        }

        .checklist-barang-document h1.cb-title {
            text-align: center;
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-decoration: underline;
            margin: 4px 0 8px;
        }

        .checklist-barang-document table.cb-info {
            width: 100%;
            border-collapse: collapse;
            margin: 0 0 8px;
        }

        .checklist-barang-document table.cb-info td {
            border: none;
            padding: 1px 4px;
            font-size: 12px;
            vertical-align: top;
        }

        .checklist-barang-document table.cb-info td.cb-label {
            width: 110px;
        }

        .checklist-barang-document table.cb-info td.cb-colon {
            width: 10px;
        }

        .checklist-barang-document .cb-kategori {
            page-break-inside: avoid;
            margin-bottom: 4px;
        }

        .checklist-barang-document table.cb-list {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin: 0;
        }

        .checklist-barang-document table.cb-list tr {
            page-break-inside: avoid;
        }

        .checklist-barang-document table.cb-list th,
        .checklist-barang-document table.cb-list td {
            border: 1px solid #333;
            padding: 2px 5px;
            vertical-align: middle;
        }

        .checklist-barang-document table.cb-list th {
            background: #f3e9ea;
            font-weight: bold;
            text-align: center;
            font-size: 10.5px;
        }

        .checklist-barang-document table.cb-list td.cb-center {
            text-align: center;
        }

        .checklist-barang-document table.cb-list td.cb-item {
            text-align: left;
        }

        /* Nama barang dimajukan supaya jelas bedanya dengan baris kategori di atasnya. */
        .checklist-barang-document table.cb-list td.cb-item-detail {
            padding-left: 24px;
        }

        .checklist-barang-document table.cb-list tr.cb-kategori-row td {
            font-weight: bold;
            font-size: 13.5px;
        }

        /* Kotak checklist baris kategori dibuat lebih besar dan bergaris tebal. */
        .checklist-barang-document table.cb-list tr.cb-kategori-row .cb-box {
            width: 15px;
            height: 15px;
            border: 2px solid #333;
        }

        .checklist-barang-document table.cb-grand-total {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin: 0;
        }

        .checklist-barang-document table.cb-grand-total td {
            border: 1px solid #333;
            padding: 3px 5px;
            font-weight: bold;
            background: #f7f7f7;
        }

        .checklist-barang-document table.cb-grand-total td.cb-center {
            text-align: center;
        }

        .checklist-barang-document .cb-box {
            width: 12px;
            height: 12px;
            border: 1px solid #333;
            margin: 0 auto;
        }

        .checklist-barang-document .cb-ket {
            height: 12px;
        }

        .checklist-barang-document p.cb-catatan {
            font-style: italic;
            font-size: 10.5px;
            margin: 6px 0 0;
        }

        .checklist-barang-document table.cb-signature {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        .checklist-barang-document table.cb-signature td {
            border: none;
            width: 50%;
            text-align: center;
            font-size: 12px;
            vertical-align: top;
            padding: 0 10px;
        }

        .checklist-barang-document .cb-sig-space {
            height: 40px;
        }

        .checklist-barang-document .cb-sig-name {
            font-weight: bold;
            text-decoration: underline;
        }

        /* position: fixed membuat dompdf mencetak footer ini di setiap halaman. */
        p.cb-footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: -0.9cm;
            margin: 0;
            padding-top: 4px;
            padding-right: 60px;
            border-top: 1px solid #333;
            text-align: right;
            font-family: 'Times New Roman', Times, serif;
            font-size: 10.5px;
            font-style: italic;
            color: #1a1a1a;
        }
    </style>
</head>

<body>

    <div class="checklist-barang-document">
        @php
            $perusahaan = \App\Models\Perusahaan::current();
            $kategoris = collect($checklistBarang ?? []);
            $totalQtyChecklist = $kategoris->sum('total');
            $namaSekolah = $sj->customer->nama_customer ?? ($sj->nama_customer ?: '-');
            $namaKepalaSekolah =
                $sj->nama_kepala_sekolah ?:
                (optional($sj->customer)->nama_kepala_sekolah ?:
                '...........................................');
            $jumlahSiswa = optional($sj->customerOrder)->jumlah_siswa;
        @endphp

        <div class="cb-kop">
            <table>
                <tr>
                    <td style="width:75px;"><br></td>
                    <td>
                        <div class="cb-company-name">{{ $perusahaan->nama_perusahaan }}</div>
                        <div class="cb-company-info">{{ $perusahaan->alamat }}</div>
                    </td>
                </tr>
            </table>
        </div>

        <h1 class="cb-title">CHECKLIST BARANG</h1>

        <table class="cb-info">
            <tr>
                <td class="cb-label">No. Surat Jalan</td>
                <td class="cb-colon">:</td>
                <td>{{ $sj->nomor_surat_jalan ?? '-' }}</td>
                <td class="cb-label">Tanggal</td>
                <td class="cb-colon">:</td>
                <td>{{ $sj->tanggal_indonesia ?: optional($sj->tanggal)->format('d/m/Y') }}</td>
            </tr>
            <tr>
                <td class="cb-label">Nama Sekolah</td>
                <td class="cb-colon">:</td>
                <td>{{ $namaSekolah }}</td>
                <td class="cb-label">No. Order</td>
                <td class="cb-colon">:</td>
                <td>{{ optional($sj->customerOrder)->nomor ?: '-' }}</td>
            </tr>
        </table>

        @forelse ($kategoris as $kategori)
            <div class="cb-kategori">
                <table class="cb-list">
                    <thead>
                        <tr>
                            <th style="width:6%">No.</th>
                            <th style="width:34%">Nama Barang</th>
                            <th style="width:10%">Ukuran</th>
                            <th style="width:9%">Qty</th>
                            <th style="width:11%">Sesuai</th>
                            <th style="width:13%">Tidak Sesuai</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="cb-kategori-row">
                            <td></td>
                            <td class="cb-item">{{ $kategori['kategori'] }}</td>
                            <td></td>
                            <td class="cb-center">{{ number_format($kategori['total'], 0, ',', '.') }}</td>
                            <td>
                                <div class="cb-box"></div>
                            </td>
                            <td>
                                <div class="cb-box"></div>
                            </td>
                            <td>
                                <div class="cb-ket"></div>
                            </td>
                        </tr>
                        @php $nomorBaris = 0; @endphp
                        @foreach ($kategori['groups'] as $group)
                            @foreach ($group['rows'] as $row)
                                @php $nomorBaris++; @endphp
                                <tr>
                                    <td class="cb-center">{{ $nomorBaris }}</td>
                                    <td class="cb-item cb-item-detail">{{ $group['label'] }}</td>
                                    <td class="cb-center">{{ $row['ukuran'] }}</td>
                                    <td class="cb-center">{{ number_format($row['qty'], 0, ',', '.') }}</td>
                                    <td>
                                        <div class="cb-box"></div>
                                    </td>
                                    <td>
                                        <div class="cb-box"></div>
                                    </td>
                                    <td>
                                        <div class="cb-ket"></div>
                                    </td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        @empty
            <table class="cb-list">
                <tbody>
                    <tr>
                        <td class="cb-center">Tidak ada rincian barang.</td>
                    </tr>
                </tbody>
            </table>
        @endforelse

        @if ($kategoris->isNotEmpty())
            <table class="cb-grand-total">
                <tr>
                    <td style="width:46%">Jumlah Keseluruhan</td>
                    <td class="cb-center" style="width:9%">{{ number_format($totalQtyChecklist, 0, ',', '.') }}</td>
                    <td style="width:45%"></td>
                </tr>
                <tr>
                    <td>Jumlah Siswa</td>
                    <td class="cb-center">{{ $jumlahSiswa !== null ? number_format($jumlahSiswa, 0, ',', '.') : '-' }}
                    </td>
                    <td></td>
                </tr>
            </table>
        @endif

        <p class="cb-catatan">Catatan: *Beri tanda centang (V) pada kolom Sesuai / Tidak Sesuai sesuai hasil
            pemeriksaan barang.</p>



        <br>

        <p class="cb-pernyataan">Barang telah diserahkan, diterima, dan diperiksa dalam kondisi baik dan lengkap, dengan
            jenis dan jumlah yang sesuai dengan rincian sebagaimana terlampir. Sejak dokumen ini ditandatangani,
            tanggung jawab atas barang beralih kepada penerima dan barang dapat digunakan sesuai dengan fungsi dan
            kegunaannya. Demikian pernyataan ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>
        <br>

        <table class="cb-signature">
            <tr>
                <td>Diterima dan Diperiksa Oleh,</td>
                <td>Diserahkan Oleh,</td>
            </tr>
            <tr>
                <td class="cb-sig-space"></td>
                <td class="cb-sig-space"></td>
            </tr>
            <tr>
                <td class="cb-sig-name">{{ $namaKepalaSekolah }}</td>
                <td class="cb-sig-name">
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                </td>
            </tr>
            <tr>
                <td>Kepala Sekolah</td>
                <td>Petugas Pengirim</td>
            </tr>
        </table>

    </div>

    <p class="cb-footer">Lampiran ini untuk dikembalikan ke penyedia, Pastikan ada Tanda Tangan Kepala Sekolah dan Stempel Basah .</p>

    {{-- Nomor halaman dicetak dompdf per dokumen ini sendiri, rata tengah di bawah garis footer. --}}
    <script type="text/php">
if (isset($pdf)) {
    $pdf->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) {
        $font = $fontMetrics->get_font("times", "normal");
        $size = 9;
        $text = "Halaman " . $pageNumber . " dari " . $pageCount;
        $width = $fontMetrics->get_text_width($text, $font, $size);
        $x = ($canvas->get_width() - $width) / 2;
        $y = $canvas->get_height() - 18;

        $canvas->text($x, $y, $text, $font, $size, [0, 0, 0]);
    });
}
</script>

</body>

</html>
