{{-- resources/views/master/barang/barcode.blade.php --}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Label - {{ $barang->nama_barang }}</title>
    <style>
        @page {
            margin: 0mm;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            font-family: Arial, Helvetica, sans-serif;
        }

        table {
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
        }

        tr {
            page-break-inside: avoid;
        }

        td {
            vertical-align: top;
            padding: 0;
        }

        @if (($gapMm ?? 0) > 0)
            td {
                padding-right: {{ (float) $gapMm }}mm;
            }

            td:last-child {
                padding-right: 0;
            }
        @endif

        /* Satu sel label */
        .cell {
            width: {{ (float) $widthMm }}mm;
            height: {{ (float) $heightMm }}mm;
            page-break-inside: avoid;
        }

        /* Tabel bingkai label. Jangan pakai table-layout: fixed: di DomPDF
           kolom jadi dibagi rata dan lebar kolom QR diabaikan */
        .label-table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Tinggi di td (bukan di table) agar isi benar-benar di tengah vertikal */
        .label-table td {
            height: {{ (float) $heightMm }}mm;
            border: none;
            padding: 0;
            vertical-align: middle;
        }

        /* KIRI: nama barang. Ukuran font dihitung di BarangLabel agar selalu muat
           (maks 11pt, mengecil hanya bila nama panjang) */
        .name-text {
            margin-left: {{ $label['kiriMm'] }}mm;
            font-weight: 700;
            font-size: {{ $label['fontPt'] }}pt;
            line-height: {{ $label['lineHeight'] }};
            text-align: left; /* justify membuat celah antarkata sangat lebar di kolom sempit */
            word-break: break-word;
        }

        /* KANAN: jarak ke nama + QR + margin kanan */
        .label-table td.qr-col {
            width: {{ $label['kolomQrMm'] }}mm;
        }

        /* QR berupa SVG vektor: tajam di resolusi printer berapa pun */
        .qr-img {
            display: block;
            margin-left: {{ $label['jarakMm'] }}mm;
            width: {{ $label['qrMm'] }}mm;
            height: {{ $label['qrMm'] }}mm;
        }

        /* Row pemisah halaman */
        tr.page-break {
            page-break-after: always;
            height: 0 !important;
        }

        tr.page-break td {
            height: 0 !important;
            padding: 0 !important;
            margin: 0 !important;
            line-height: 0 !important;
            font-size: 0 !important;
            border: none !important;
        }
    </style>
</head>

<body>
    @php
        $cols = max(1, (int) ($perRow ?? 1));
        $pages = (int) ceil(($copies ?? 1) / $cols);
    @endphp

    <table>
        @for ($p = 0; $p < $pages; $p++)
            <tr>
                @for ($c = 0; $c < $cols; $c++)
                    @php $idx = $p * $cols + $c; @endphp
                    @if ($idx < ($copies ?? 1))
                        <td>
                            <div class="cell">
                                <table class="label-table">
                                    <tr>
                                        {{-- Kiri: Nama, tengah vertikal --}}
                                        <td>
                                            <div class="name-text">{{ $label['nama'] }}</div>
                                        </td>

                                        {{-- Kanan: QR, tengah vertikal --}}
                                        <td class="qr-col">
                                            <img src="{{ $qr }}" alt="QR" class="qr-img">
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </td>
                    @else
                        <td>
                            <div class="cell" style="border:none;"></div>
                        </td>
                    @endif
                @endfor
            </tr>
            @if ($p < $pages - 1)
                <tr class="page-break">
                    <td colspan="{{ $cols }}"></td>
                </tr>
            @endif
        @endfor
    </table>
</body>

</html>