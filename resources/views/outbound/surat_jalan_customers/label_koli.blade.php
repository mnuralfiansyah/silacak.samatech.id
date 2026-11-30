<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Label Koli Surat Jalan</title>
    <style>
        @page {
            margin: 0;
            size: 100mm 100mm;
        }

        * {
            margin: 0;
            padding: 0;
        }

        html,
        body {
            font-family: "ArialBlack", "Arial Black", Arial, Helvetica, sans-serif;
        }

        .label {
            width: 100mm;
            height: 100mm;
            display: table;
        }

        .label-inner {
            display: table-cell;
            vertical-align: middle;
            text-align: center;
        }

        .isi {
            width: 90mm;
            margin: 0 auto;
        }

        .koli {
            font-size: {{ $koli_font_pt }}pt;
            font-weight: bold;
            line-height: {{ $line_height }};
        }

        .customer {
            font-size: {{ $nama_font_pt }}pt;
            font-weight: bold;
            line-height: {{ $line_height }};
            margin-bottom: 10pt;
             margin-top: 10pt;
        }

        /* position: fixed membuat dompdf mencetak footer ini di setiap halaman/label. */
        p.cb-footer {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 3mm;
            margin: 0;
            padding-top: 1mm;
            padding-right: 8mm;
            border-top: 1px solid #000;
            text-align: right;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 6pt;
            font-style: italic;
            font-weight: normal;
            color: #000;
        }
    </style>
</head>

<body>
    @foreach ($labels as $label)
        <div class="label"@if (!$loop->last) style="page-break-after: always;" @endif>
            <div class="label-inner">
                <div class="isi">
                    <div class="customer">{!! implode('<br>', array_map('e', $nama_lines)) !!}</div>
                    <div class="koli">{{ $label->urutan }}/{{ $jumlah_koli }}</div>
                </div>
            </div>
        </div>
    @endforeach

    <p class="cb-footer">Lampiran ini untuk dikembalikan ke penyedia, Pastikan ada Tanda Tangan Kepala Sekolah dan Stempel Basah .</p>
</body>

</html>
