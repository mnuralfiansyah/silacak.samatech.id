<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Cetak Label - Multiple Barang</title>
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

        /* Tabel bingkai label (full CSS2, aman DomPDF) */
        .label-table {
            width: 100%;
            height: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .label-table>tbody>tr>td {
            border: none;
        }

        /* KIRI: area nama lebar, diberi border-right sebagai pemisah */
        .name-left {
            width: 65%;
            text-align: right;
            vertical-align: middle;
            padding: 1mm 5mm 1mm 2mm; /* margin kanan 5mm */
        }

        .name-text {
            font-weight: 700;
            font-size: 8pt; /* Diperkecil dari 12pt untuk label 50x20mm */
            line-height: 1.1;
            word-break: break-word;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 3; /* Maksimal 3 baris */
            -webkit-box-orient: vertical;
        }

        /* KANAN: container kolom */
        .right-col {
            width: 35%;
            padding: 0;
        }

        /* Outer table agar GRUP (QR+KODE) bisa center vertikal */
        .right-outer {
            width: 100%;
            height: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .right-outer td {
            vertical-align: middle;
            text-align: center;
        }

        /* Inner table: QR di atas, KODE di bawah */
        .qr-inner {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .qr-td {
            padding: 3mm 3mm 1mm 1mm; /* Kasih padding kanan lebih besar */
            text-align: center;
        }

        .code-td {
            font-weight: 700;
            font-size: 6pt; /* Diperkecil dari 11pt */
            padding: 0.5mm 1mm;
            height: auto;
            vertical-align: middle;
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .qr-img {
            display: block;
            margin: 0 auto;
            image-rendering: pixelated;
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
        $copiesPerBarang = (int) ($copies ?? 1);
        $qrMm = 50;
        
        // Buat array flat berisi semua label yang akan dicetak
        $allLabels = [];
        foreach ($barangs as $barang) {
            $codeText = $barang->kode_barang ?? ($barang->barcode_barang ?? $barang->id);
            $qr = $qrDataUris[$barang->id] ?? '';
            
            // Tambahkan label sebanyak $copiesPerBarang
            for ($i = 0; $i < $barang->qty; $i++) {
                $allLabels[] = [
                    'nama' => $barang->nama_barang,
                    'kode' => $codeText,
                    'qr' => $qr,
                ];
            }
        }
        
        $totalLabels = count($allLabels);
        $totalRows = (int) ceil($totalLabels / $cols);
    @endphp

    <table>
        @for ($row = 0; $row < $totalRows; $row++)
            <tr>
                @for ($col = 0; $col < $cols; $col++)
                    @php
                        $labelIndex = $row * $cols + $col;
                    @endphp
                    
                    @if ($labelIndex < $totalLabels)
                        @php
                            $label = $allLabels[$labelIndex];
                        @endphp
                        <td>
                            <div class="cell">
                                <table class="label-table">
                                    <tr>
                                        {{-- Kiri: Nama --}}
                                        <td class="name-left">
                                            <div class="name-text">{{ $label['nama'] }}</div>
                                        </td>

                                        {{-- Kanan: GRUP (QR + KODE) center vertikal & horizontal --}}
                                        <td class="right-col">
                                            <table class="right-outer">
                                                <tr>
                                                    <td>
                                                        <table class="qr-inner">
                                                            <tr>
                                                                <td class="qr-td">
                                                                    <img src="{{ $label['qr'] }}" alt="QR"
                                                                        class="qr-img" width="{{ $qrMm }}"
                                                                        height="{{ $qrMm }}">
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td class="code-td">{{ $label['kode'] }}</td>
                                                            </tr>
                                                        </table>
                                                    </td>
                                                </tr>
                                            </table>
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
            
            {{-- Page break logic bisa ditambahkan jika perlu per halaman --}}
            {{-- Misalnya jika ingin page break setiap X baris --}}
        @endfor
    </table>
</body>

</html>